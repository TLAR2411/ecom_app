<?php

namespace App\Http\Controllers\Api\Accounting;

use App\Enum\CashDenomination\CashDenominationStatusEnum;
use App\Helpers\KhmerDateHelper;
use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\CashEvent;
use App\Models\ChartAccount;
use App\Models\Receive;
use Carbon\CarbonPeriod;
use Illuminate\Support\Facades\DB;

// Add this import for DB facade
use App\Models\Journal;
use App\Models\JournalSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use App\Models\Currency;
use Illuminate\Support\Facades\Cache;

class JournalReportController extends Controller
{

    public function cashFlowSummary(Request $request)
    {
        try {
            $currency = $this->getCurrency($request);
            $startDate = Carbon::parse($request->filter['start_date'] ?? Carbon::now())->format('Y-m-d');

            // Define Account Codes
            $codes = ['hand' => 1100, 'bank' => 1200];

            // 1. Get Opening Balances (Total sum before start date)
            $openingBalances = $this->getBalancesBefore($startDate, $codes, $currency->id);

            // 2. Get Daily Transactions (Detailed data for the specific date)
            $cashOnHandData = $this->getDailyJournal($startDate, $codes['hand'], $currency->id);
            $cashInBankData = $this->getDailyJournal($startDate, $codes['bank'], $currency->id);

            return response()->json([
                'status' => true,
                'data' => [
                    'currency' => $currency->show,
                    'current_date' => KhmerDateHelper::getDate(now()->format('d/m/Y')),
                    'selected_date' => KhmerDateHelper::getDate(Carbon::parse($startDate)->format('d/m/Y')),
                    'selected_branch' => $this->getBranchName(),
                    'cash' => [
                        'chart_account' => ChartAccount::where('code', $codes['hand'])->first(),
                        'first_balance' => $openingBalances['hand'],
                        'last_balance' => $openingBalances['hand'] + $cashOnHandData->sum('balance'),
                        'data' => $cashOnHandData
                    ],
                    'bank' => [
                        'chart_account' => ChartAccount::where('code', $codes['bank'])->first(),
                        'first_balance' => $openingBalances['bank'],
                        'last_balance' => $openingBalances['bank'] + $cashInBankData->sum('balance'),
                        'data' => $cashInBankData
                    ]
                ]
            ]);
        } catch (\Throwable $th) {
            return response()->json(['status' => false, 'message' => $th->getMessage()], 500);
        }
    }

    /**
     * Helper to fetch opening balances for multiple codes in one go
     */
    private function getBalancesBefore($date, array $codes, $currencyId)
    {
        $results = Journal::query()
            ->join('chart_accounts as ca', 'ca.code', 'journals.account_code')
            ->whereBranch($this->getBranch())
            ->whereDate('journals.journal_date', '<', $date)
            ->where('currency_id', $currencyId)
            ->whereIn('ca.code', $codes)
            ->select('ca.code', DB::raw('SUM(journals.balance) as total'))
            ->groupBy('ca.code')
            ->pluck('total', 'code');

        return [
            'hand' => $results[$codes['hand']] ?? 0,
            'bank' => $results[$codes['bank']] ?? 0,
        ];
    }

    /**
     * Helper to fetch daily transaction details
     */
    private function getDailyJournal($date, $code, $currencyId)
    {
        return Journal::query()
            ->join('chart_accounts as ca', 'ca.code', 'journals.account_code')
            ->whereBranch($this->getBranch())
            ->whereDate('journals.journal_date', $date)
            ->where('currency_id', $currencyId)
            ->where(fn($q) => $q->where('ca.code', $code)->orWhere('ca.group', $code))
            ->select([
                'ca.code', 'ca.name_en', 'ca.name_kh',
                'journals.description', 'journals.credit', 'journals.debit', 'journals.balance'
            ])
            ->orderByDesc('journals.balance')
            ->get();
    }

    private function getCurrency($request)
    {
        if (isset($request->filter['currency_id'])) {
            return Currency::findOrFail($request->filter['currency_id']);
        }
        return Cache::remember('default_system_currency', 86400, fn() => Currency::where('default', true)->first());
    }

    private function getBranchName()
    {
        $branchId = $this->getBranch();
        if ($branchId === "*") return "គ្រប់សាខា";
        return Branch::find($branchId)->name_kh ?? "";
    }

    public function cashDenominationTracking(Request $request)
    {
        try {
            $branch = $this->getBranch(); // Assume this returns ID or '*'
            $userId = $this->getUser()->id;
            $currency = $this->getCurrency($request);
            $startDate = Carbon::parse($request->filter['start_date'] ?? Carbon::now())->format('Y-m-d');
            $endDate = Carbon::parse($request->filter['end_date'] ?? Carbon::now())->format('Y-m-d');
            $settings = JournalSetting::whereIn(
                'key',
                [
                    'cash_on_hand',
                ]
            )->pluck('value', 'key');

            $cashDenomination = Currency::query()
                ->where('is_active', true)
                ->with(['cashDenominationTypes' => function ($query) use ($branch, $startDate, $endDate) {
                    $query->select([
                        'cash_denomination_types.id',
                        'cash_denomination_types.currency_id',
                        'cash_denomination_types.value',
                    ])
                        // Use a subquery for the sum to avoid join multiplication issues
                        ->selectSub(function ($sub) use ($branch, $startDate, $endDate) {
                            $sub->from('cash_denomination_details as cdd')
                                ->join('cash_denominations as cd', 'cd.id', 'cdd.cash_denomination_id')
                                ->whereColumn('cdd.cash_denomination_type_id', 'cash_denomination_types.id')
                                ->where('cdd.status', CashDenominationStatusEnum::CHECKED)
                                ->where('cd.status', CashDenominationStatusEnum::CHECKED);

                            // Filter by Branch
                            if ($branch !== '*') {
                                $sub->where('cd.branch_id', $branch);
                            }

                            // Filter by Date
                            if ($startDate) {
                                $sub->whereDate('cd.cash_date', '<=', $startDate);
                            }

                            $sub->selectRaw('COALESCE(SUM(cdd.value), 0)');
                        }, 'total_value')
                        ->orderByDesc('value');
                }])
                ->get()
                ->map(function ($currency) use ($branch, $userId, $startDate, $endDate) {
                    // 2. Calculate Totals per Currency (Avoiding Huge Joins)

                    // Query for Cash Amount
                    $cdQuery = DB::table('cash_denominations')
                        ->where('currency_id', $currency->id)
                        ->where('status', CashDenominationStatusEnum::CHECKED);

                    // Query for Events (Lost/Own/Overpaid)
                    $ceQuery = DB::table('cash_events as ce')
                        ->join('cash_event_types as cet', 'cet.id', 'ce.cash_event_type_id')
                        ->where('ce.currency_id', $currency->id);

                    // Apply Branch Logic
                    if ($branch !== '*') {
                        $cdQuery->where('branch_id', $branch);
                        // Assuming events are linked to branches through some logic,
                        // otherwise you may need a join here for ceQuery.
                    } elseif ($this->getUser()->manage_branch == 2) {
                        $cdQuery->join('user_branches as ub', 'ub.branch_id', 'cash_denominations.branch_id')
                            ->where('ub.user_id', $userId);
                    }

                    // Apply Date Logic
                    if ($startDate) {
                        $cdQuery->whereDate('cash_denominations.cash_date', '<=', $startDate);
                    }

                    $currency->cash_amount = $cdQuery->sum('cash_amount');
                    $currency->employee_lost_money = (clone $ceQuery)->where('cash_event_type_id', 1)->sum(DB::raw('balance_amount * cet.value'));
                    $currency->employee_own_money = (clone $ceQuery)->where('cash_event_type_id', 2)->sum(DB::raw('balance_amount * cet.value'));
                    $currency->employee_overpaid = (clone $ceQuery)->where('cash_event_type_id', 3)->sum(DB::raw('balance_amount * cet.value'));

                    return $currency;
                });

            $cashInBranch = Journal::query()
                ->whereBranch($this->getBranch())
                ->where("journal_date", "<=", $startDate)
                ->where('account_code', $settings['cash_on_hand'])
                ->get();

            $cashEvent = CashEvent::query()
                ->whereBranch($this->getBranch())
                ->where("cash_date", "<=", $startDate)
                ->where('cash_event_type_id', 1)
                ->get();


            return response()->json([
                'status' => true,
                'data' => [
                    'currency' => $currency->show,
                    'current_date' => KhmerDateHelper::getDate(now()->format('d/m/Y')),
                    'selected_date' => KhmerDateHelper::getDate(Carbon::parse($startDate)->format('d/m/Y')),
                    'selected_branch' => $this->getBranchName(),
                    'cash_denomination' => $cashDenomination,
                    'real_cash_branch' => $cashInBranch->sum('balance'),
                    'cash_lost' => $cashEvent->sum('balance_amount')
                ]
            ]);
        } catch (\Throwable $th) {
            return response()->json([
                'status' => false,
                'message' => $th->getMessage()
            ], 500);
        }
    }

    public function balanceSheetSummary(Request $request)
    {
        try {
            $currency = Cache::remember('default_system_currency', 86400, function () {
                return Currency::where('default', true)->first();
            });
            if (isset($request->filter['currency_id'])) {
                $currency = Currency::findOrFail($request->filter['currency_id']);
            }

            $startDate = Carbon::parse($request->filter['start_date'] ?? Carbon::now())->format('Y-m-d');

            $asset = $liabilities = $equity = [];
            $totalAssets = $totalLiabilities = $totalEquity = $totalProfitAndLoss = 0;

            // Fetch Journal Data
            $data = Journal::query()
                ->join('chart_accounts as ca', 'ca.code', 'journals.account_code')
                ->join('account_types as at', 'at.id', 'ca.account_type_id')
                ->whereBranch($this->getBranch())
                ->whereDate('journals.journal_date', '<=', $startDate)
                ->where('journals.currency_id', $currency->id)
                ->select([
                    'ca.code as account_code',
                    'ca.name_en as account_name_en',
                    'ca.name_kh as account_name_kh',
                    'at.id as account_type',
                    DB::raw("CASE
                                WHEN at.id IN (2, 3, 4, 5) THEN SUM(journals.balance) * -1
                                ELSE SUM(journals.balance)
                            END as total_amount")
                ])
                ->groupBy('ca.code', 'ca.name_en', 'ca.name_kh', 'at.id')
                ->orderBy('at.id')
                ->orderBy('ca.code')
                ->havingRaw('total_amount <> 0')
                ->get();

            // Static Record for Profit


            $netIncomeSetting = JournalSetting::where('key', 'net_income')->first();
            $netIncomeCode = $netIncomeSetting->value ?? null;

            $netIncome = ChartAccount::query()
                ->join('account_types as at', 'at.id', '=', 'chart_accounts.account_type_id')
                ->where('chart_accounts.code', $netIncomeCode)
                ->select([
                    'chart_accounts.code',
                    'chart_accounts.name_en as name_en', // Adjusted to match typical naming
                    'chart_accounts.name_kh as name_kh',
                    'chart_accounts.account_type_id',
                ])
                ->first();

            $staticRecord = [
                'account_code' => $netIncome->code ?? null,
                'account_name_en' => $netIncome->name_en ?? "Net Income",
                'account_name_kh' => $netIncome->name_kh ?? "ប្រាក់ចំណេញ",
                'account_type' => $netIncome->account_type_id ?? 3,
                'total_amount' => 0,
            ];

            // Categorizing Journal Data
            foreach ($data as $item) {
                switch ($item->account_type) {
                    case 1: // Asset
                        $asset[] = $item;
                        $totalAssets += $item->total_amount;
                        break;
                    case 2: // Liabilities
                        $liabilities[] = $item;
                        $totalLiabilities += $item->total_amount;
                        break;
                    case 3: // Equity
                        if ($item->account_code == $netIncome->code) {
                            $staticRecord['total_amount'] += $item->total_amount;
                        } else {
                            $equity[] = $item;
                            $totalEquity += $item->total_amount;
                        }
                        break;
                    case 4:
                        $staticRecord['total_amount'] += $item->total_amount;
                        break;
                    case 5: // Profit & Loss
                        $staticRecord['total_amount'] += $item->total_amount;
                        break;
                }
            }

            // Add Static Record if it has a balance
            if ($staticRecord['total_amount'] != 0) {
                $equity[] = $staticRecord;
            }

            return response()->json([
                'status' => true,
                'data' => [
                    'currency' => $currency->show,
                    'count' => $data->count(),
                    'selected_date' => KhmerDateHelper::getDate(Carbon::parse($startDate)->format('d/m/Y')),
                    'selected_branch' => $this->getBranch() == "*" ? "គ្រប់សាខា" : Branch::find($this->getBranch())->name_kh,
                    'asset' => $asset,
                    'total_asset' => $totalAssets,
                    'liabilities' => $liabilities,
                    'total_liabilities' => $totalLiabilities,
                    'equity' => $equity,
                    'total_equity' => $totalEquity + $totalProfitAndLoss + $staticRecord['total_amount'],
                    'total_LEP' => $totalProfitAndLoss + $totalLiabilities + $totalEquity + $staticRecord['total_amount'],
                ]
            ]);
        } catch (\Throwable $th) {
            return response()->json([
                'status' => false,
                'message' => $th->getMessage()
            ], 500);
        }
    }

    public function balanceSheetYearly(Request $request)
    {
        try {
            $currency = Cache::remember('default_system_currency', 86400, function () {
                return Currency::where('default', true)->first();
            });
            if (isset($request->filter['currency_id'])) {
                $currency = Currency::findOrFail($request->filter['currency_id']);
            }

            $thisYear = Carbon::now()->year;
            $years = [$thisYear, $thisYear - 1, $thisYear - 2];

            $startDate = Carbon::now()->format('Y-m-d');

            $asset = $liabilities = $equity = [];
            $totalAssets1 = $totalAssets2 = $totalAssets3 = $totalLiabilities1 = $totalLiabilities2 = $totalLiabilities3 = $totalEquity1 = $totalEquity2 = $totalEquity3 = 0;

            // Fetch Journal Data
            $data = Journal::query()
                ->join('chart_accounts as ca', 'ca.code', 'journals.account_code')
                ->join('account_types as at', 'at.id', 'ca.account_type_id')
                ->whereBranch($this->getBranch())
                ->where('journals.currency_id', $currency->id)
                ->select([
                    'ca.code as account_code',
                    'ca.name_en as account_name_en',
                    'ca.name_kh as account_name_kh',
                    'at.id as account_type',
                    DB::raw("SUM(CASE
                            WHEN YEAR(journals.journal_date) = '" . $years[0] . "'
                            THEN
                                CASE
                                    WHEN at.id IN (2, 3, 4, 5) THEN journals.balance * -1
                                    ELSE journals.balance
                                END
                            ELSE 0
                        END) as total_year1"),
                    DB::raw("SUM(CASE
                            WHEN YEAR(journals.journal_date) = '" . $years[1] . "'
                            THEN
                                CASE
                                    WHEN at.id IN (2, 3, 4, 5) THEN journals.balance * -1
                                    ELSE journals.balance
                                END
                            ELSE 0
                        END) as total_year2"),
                    DB::raw("SUM(CASE
                            WHEN YEAR(journals.journal_date) = '" . $years[2] . "'
                            THEN
                                CASE
                                    WHEN at.id IN (2, 3, 4, 5) THEN journals.balance * -1
                                    ELSE journals.balance
                                END
                            ELSE 0
                        END) as total_year3"),
                ])
                ->groupBy('ca.code', 'ca.name_en', 'ca.name_kh', 'at.id')
                ->orderBy('at.id')
                ->orderBy('ca.code')
                //                ->havingRaw('total_amount <> 0')
                ->get();

            // Static Record for Profit


            $netIncomeSetting = JournalSetting::where('key', 'net_income')->first();
            $netIncomeCode = $netIncomeSetting->value ?? null;

            $netIncome = ChartAccount::query()
                ->join('account_types as at', 'at.id', '=', 'chart_accounts.account_type_id')
                ->where('chart_accounts.code', $netIncomeCode)
                ->select([
                    'chart_accounts.code',
                    'chart_accounts.name_en as name_en', // Adjusted to match typical naming
                    'chart_accounts.name_kh as name_kh',
                    'chart_accounts.account_type_id',
                ])
                ->first();

            $staticRecord = [
                'account_code' => $netIncome->code ?? null,
                'account_name_en' => $netIncome->name_en ?? "Net Income",
                'account_name_kh' => $netIncome->name_kh ?? "ប្រាក់ចំណេញ",
                'account_type' => $netIncome->account_type_id ?? 3, // Equity
                'total_year1' => 0,
                'total_year2' => 0,
                'total_year3' => 0,
            ];

            // Categorizing Journal Data
            foreach ($data as $item) {
                switch ($item->account_type) {
                    case 1: // Asset
                        $asset[] = $item;
                        $totalAssets1 += $item->total_year1;
                        $totalAssets2 += $item->total_year2;
                        $totalAssets3 += $item->total_year3;
                        break;
                    case 2: // Liabilities
                        $liabilities[] = $item;
                        $totalLiabilities1 += $item->total_year1;
                        $totalLiabilities2 += $item->total_year2;
                        $totalLiabilities3 += $item->total_year3;
                        break;
                    case 3: // Equity
                        if ($item->chart_account_code == $netIncome->code) {
                            $staticRecord['total_year1'] += $item->total_year1;
                            $staticRecord['total_year2'] += $item->total_year2;
                            $staticRecord['total_year3'] += $item->total_year3;
                        } else {
                            $equity[] = $item;
                            $totalEquity1 += $item->total_year1;
                            $totalEquity2 += $item->total_year2;
                            $totalEquity3 += $item->total_year3;
                        }
                        break;
                    case 4:
                        $staticRecord['total_year1'] += $item->total_year1;
                        $staticRecord['total_year2'] += $item->total_year2;
                        $staticRecord['total_year3'] += $item->total_year3;
                        break;
                    case 5: // Profit & Loss
                        $staticRecord['total_year1'] += $item->total_year1;
                        $staticRecord['total_year2'] += $item->total_year2;
                        $staticRecord['total_year3'] += $item->total_year3;
                        break;
                }
            }

            // Add Static Record if it has a balance
            if ($staticRecord['total_year1'] != 0 || $staticRecord['total_year2'] != 0 || $staticRecord['total_year2'] != 0) {
                $equity[] = $staticRecord;
            }

            return response()->json([
                'status' => true,
                'data' => [
                    'currency' => $currency->show,
                    'count' => $data->count(),
                    'selected_date' => KhmerDateHelper::getDate(Carbon::parse($startDate)->format('d/m/Y')),
                    'selected_branch' => $this->getBranch() == "*" ? "គ្រប់សាខា" : Branch::find($this->getBranch())->name_kh,
                    'year' => $years,
                    'asset' => $asset,
                    'total_asset1' => $totalAssets1,
                    'total_asset2' => $totalAssets2,
                    'total_asset3' => $totalAssets3,
                    'liabilities' => $liabilities,
                    'total_liabilities1' => $totalLiabilities1,
                    'total_liabilities2' => $totalLiabilities2,
                    'total_liabilities3' => $totalLiabilities3,
                    'equity' => $equity,
                    'total_equity1' => $totalEquity1 + $staticRecord['total_year1'],
                    'total_equity2' => $totalEquity2 + $staticRecord['total_year2'],
                    'total_equity3' => $totalEquity3 + $staticRecord['total_year3'],
                    'total_LEP1' => $totalLiabilities1 + $totalEquity1 + $staticRecord['total_year1'],
                    'total_LEP2' => $totalLiabilities2 + $totalEquity2 + $staticRecord['total_year2'],
                    'total_LEP3' => $totalLiabilities3 + $totalEquity3 + $staticRecord['total_year3'],
                ]
            ]);
        } catch (\Throwable $th) {
            return response()->json([
                'status' => false,
                'message' => $th->getMessage()
            ], 500);
        }
    }

    public function balanceSheetMonthly(Request $request)
    {
        try {
            $currency = Cache::remember('default_system_currency', 86400, function () {
                return Currency::where('default', true)->first();
            });
            if (isset($request->filter['currency_id'])) {
                $currency = Currency::findOrFail($request->filter['currency_id']);
            }

            // 1. Determine the target year. Use the year from the 'start_date'
            // filter, or default to the current year.
            $targetDate = Carbon::parse($request->filter['start_date'] ?? Carbon::now());

            // 2. Set the date range to the full calendar year of the target date.
            $startDate = Carbon::createFromDate($targetDate->year, 1, 1)->startOfYear();
            $endDate = $startDate->copy()->endOfYear();
            $branchId = $this->getBranch();

            // 3. Generate a list of all months in 'YYYY-MM' format for the period.
            $period = CarbonPeriod::create($startDate, '1 month', $endDate);

            $monthsKhmer = [];
            $months = []; // 'YYYY-MM' format for SQL aliases
            foreach ($period as $date) {
                $monthsKhmer[] = KhmerDateHelper::getKhmerMonth($date->format('d/m/Y'));
                $months[] = $date->format('Y-m');
            }

            // 4. Dynamically build the SELECT statements for SQL-based pivoting.
            $accountDetailsSelect = [
                'ca.code as chart_account_code',
                'ca.name_en as chart_account_name_en',
                'ca.name_kh as chart_account_name_kh',
                'at.id as account_type', // Keep account_type for categorization
            ];

            $monthlyBalanceSelects = [];
            foreach ($months as $month) {
                // Use backticks (`) for the alias to handle the hyphen in 'YYYY-MM'.
                // Apply the balance sign logic from your original balance sheet query.
                $monthlyBalanceSelects[] = DB::raw("SUM(CASE
                                WHEN DATE_FORMAT(journals.journal_date, '%Y-%m') = '{$month}'
                                THEN
                                    CASE
                                        WHEN at.id IN (2, 3, 4, 5) THEN journals.balance * -1
                                        ELSE journals.balance
                                    END
                                ELSE 0
                            END) as `{$month}`");
            }

            // Combine base select and dynamic monthly selects
            $selects = array_merge(
                $accountDetailsSelect,
                $monthlyBalanceSelects,
                [
                    // Add a total for the entire period (current year)
                    DB::raw("SUM(CASE
                                WHEN at.id IN (2, 3, 4, 5) THEN journals.balance * -1
                                ELSE journals.balance
                            END) as total_period_amount")
                ]
            );


            // 5. Define a base query for joins, date range, and grouping.
            $baseQuery = Journal::query()
                ->join('chart_accounts as ca', 'ca.code', 'journals.account_code')
                ->join('account_types as at', 'at.id', 'ca.account_type_id') // Join account_types for 'at.id'
                ->whereBetween('journals.journal_date', [$startDate, $endDate])
                ->where('currency_id', $currency->id)
                ->groupBy('ca.code', 'ca.name_en', 'ca.name_kh', 'at.id') // Group by account_type too
                ->orderBy('at.id') // Order by account type for consistent grouping
                ->orderBy('ca.code');

            if ($branchId && $branchId !== '*') { // Handle 'all branches' case
                $baseQuery->where('journals.branch_id', $branchId); // Assuming branch_id is on journals table
            }

            // 6. Execute query to fetch all relevant accounts for Balance Sheet types.
            // Account types: 1 (Asset), 2 (Liability), 3 (Equity), 4 (Revenue), 5 (Expense)
            $data = (clone $baseQuery)
                ->whereIn('at.id', [1, 2, 3, 4, 5])
                ->select($selects)
                ->get();

            // Filter out records where all monthly totals and the period total are zero
            $data = $data->filter(function ($item) use ($months) {
                foreach ($months as $month) {
                    if (($item->{$month} ?? 0) != 0) {
                        return true;
                    }
                }
                return ($item->total_period_amount ?? 0) != 0;
            });


            // Static Record for Net Income (Profit/Loss) - derived from Revenue (4) and Expense (5) accounts
            $netIncomeSetting = JournalSetting::where('key', 'net_income')->first();
            $netIncomeCode = $netIncomeSetting->value ?? null;
            $netIncomeAccount = null;

            if ($netIncomeCode) {
                $netIncomeAccount = ChartAccount::query()
                    ->join('account_types as at', 'at.id', '=', 'chart_accounts.account_type_id')
                    ->where('chart_accounts.code', $netIncomeCode)
                    ->select([
                        'chart_accounts.code',
                        'chart_accounts.name_en',
                        'chart_accounts.name_kh',
                        'chart_accounts.account_type_id',
                    ])
                    ->first();
            }

            $staticRecord = [
                'chart_account_code' => $netIncomeAccount->code ?? 'NET_INCOME',
                'chart_account_name_en' => $netIncomeAccount->name_en ?? "Net Income",
                'chart_account_name_kh' => $netIncomeAccount->name_kh ?? "ប្រាក់ចំណេញ",
                'account_type' => $netIncomeAccount->account_type_id ?? 3, // Default to Equity
            ];
            // Initialize monthly and period totals for static record
            foreach ($months as $month) {
                $staticRecord[$month] = 0.00;
            }
            $staticRecord['total_period_amount'] = 0.00;


            // Initialize summary totals
            $assetData = [];
            $liabilitiesData = [];
            $equityData = [];

            $monthlyAssetTotals = array_fill_keys($months, 0.00);
            $monthlyLiabilityTotals = array_fill_keys($months, 0.00);
            $monthlyEquityTotals = array_fill_keys($months, 0.00);

            $grandTotalAssets = 0.00;
            $grandTotalLiabilities = 0.00;
            $grandTotalEquity = 0.00;


            // 7. Categorizing Journal Data and calculating totals
            foreach ($data as $item) {
                $monthlyAmounts = [];
                $itemPeriodTotal = 0;
                foreach ($months as $month) {
                    $amount = (float)($item->{$month} ?? 0.00);
                    $monthlyAmounts[$month] = $amount;
                    $itemPeriodTotal += $amount;
                }
                // Override the total_period_amount from DB with sum of monthly for consistency
                $item->total_period_amount = $itemPeriodTotal;


                switch ($item->account_type) {
                    case 1: // Asset
                        $assetData[] = [
                            'chart_account_code' => $item->chart_account_code,
                            'chart_account_name_en' => $item->chart_account_name_en,
                            'chart_account_name_kh' => $item->chart_account_name_kh,
                            'monthly_amounts' => $monthlyAmounts,
                            'total' => $item->total_period_amount,
                        ];
                        foreach ($months as $month) {
                            $monthlyAssetTotals[$month] += $monthlyAmounts[$month];
                        }
                        $grandTotalAssets += $item->total_period_amount;
                        break;
                    case 2: // Liabilities
                        $liabilitiesData[] = [
                            'chart_account_code' => $item->chart_account_code,
                            'chart_account_name_en' => $item->chart_account_name_en,
                            'chart_account_name_kh' => $item->chart_account_name_kh,
                            'monthly_amounts' => $monthlyAmounts,
                            'total' => $item->total_period_amount,
                        ];
                        foreach ($months as $month) {
                            $monthlyLiabilityTotals[$month] += $monthlyAmounts[$month];
                        }
                        $grandTotalLiabilities += $item->total_period_amount;
                        break;
                    case 3: // Equity
                        if ($item->chart_account_code == ($netIncomeAccount->code ?? null)) {
                            // This is the Net Income account itself, sum its value into staticRecord
                            foreach ($months as $month) {
                                $staticRecord[$month] += $monthlyAmounts[$month];
                            }
                            $staticRecord['total_period_amount'] += $item->total_period_amount;
                        } else {
                            $equityData[] = [
                                'chart_account_code' => $item->chart_account_code,
                                'chart_account_name_en' => $item->chart_account_name_en,
                                'chart_account_name_kh' => $item->chart_account_name_kh,
                                'monthly_amounts' => $monthlyAmounts,
                                'total' => $item->total_period_amount,
                            ];
                            foreach ($months as $month) {
                                $monthlyEquityTotals[$month] += $monthlyAmounts[$month];
                            }
                            $grandTotalEquity += $item->total_period_amount;
                        }
                        break;
                    case 4: // Revenue (contributes to Net Income)
                    case 5: // Expense (contributes to Net Income)
                        // Sum all revenue and expense into the staticRecord for Net Income calculation
                        foreach ($months as $month) {
                            $staticRecord[$month] += $monthlyAmounts[$month];
                        }
                        $staticRecord['total_period_amount'] += $item->total_period_amount;
                        break;
                }
            }

            // Add Static Record (Net Income) to Equity if it has any balance across the months
            $hasStaticRecordBalance = false;
            foreach ($months as $month) {
                if ($staticRecord[$month] != 0) {
                    $hasStaticRecordBalance = true;
                    break;
                }
            }
            if ($staticRecord['total_period_amount'] != 0) { // Also check overall period total
                $hasStaticRecordBalance = true;
            }


            if ($hasStaticRecordBalance) {
                $equityData[] = [
                    'chart_account_code' => $staticRecord['chart_account_code'],
                    'chart_account_name_en' => $staticRecord['chart_account_name_en'],
                    'chart_account_name_kh' => $staticRecord['chart_account_name_kh'],
                    'monthly_amounts' => array_intersect_key($staticRecord, array_flip($months)), // Extract only monthly amounts
                    'total' => $staticRecord['total_period_amount'],
                ];
            }

            // Calculate final total equity for each month including net income
            foreach ($months as $month) {
                $monthlyEquityTotals[$month] += $staticRecord[$month];
            }
            $grandTotalEquity += $staticRecord['total_period_amount'];


            // 8. Prepare final summary totals for Liabilities + Equity
            $monthlyLEPTotals = array_fill_keys($months, 0.00);
            foreach ($months as $month) {
                $monthlyLEPTotals[$month] = $monthlyLiabilityTotals[$month] + $monthlyEquityTotals[$month];
            }
            $grandTotalLEP = $grandTotalLiabilities + $grandTotalEquity;


            // 9. Prepare the final structured data for the response.
            return response()->json([
                'status' => true,
                'data' => [
                    'selected_date' => KhmerDateHelper::getDate(Carbon::now()->format('d/m/Y')),
                    'selected_branch' => ($this->getBranch() == "*" || !$this->getBranch()) ? "គ្រប់សាខា" : (Branch::find($branchId)->name_kh ?? "Unknown Branch"),
                    'report_info' => [
                        'start_date' => $startDate->format('d-M-Y'),
                        'end_date' => $endDate->format('d-M-Y'),
                        'selected_branch' => $branchId ? (Branch::find($branchId)->name_kh ?? 'Unknown Branch') : "គ្រប់សាខា",
                    ],
                    'currency' => $currency->show,
                    'months_khmer' => $monthsKhmer, // Khmer month names for display
                    'year' => $startDate->format('Y'), // The year for which the report is generated
                    'months' => $months, // 'YYYY-MM' formats for keying data

                    'asset' => $assetData,
                    'total_asset_per_month' => $monthlyAssetTotals,
                    'grand_total_asset' => $grandTotalAssets,

                    'liabilities' => $liabilitiesData,
                    'total_liabilities_per_month' => $monthlyLiabilityTotals,
                    'grand_total_liabilities' => $grandTotalLiabilities,

                    'equity' => $equityData,
                    'total_equity_per_month' => $monthlyEquityTotals,
                    'grand_total_equity' => $grandTotalEquity,

                    'total_LEP_per_month' => $monthlyLEPTotals,
                    'grand_total_LEP' => $grandTotalLEP,

                    // Optional: for verification (Assets = Liabilities + Equity)
                    'balance_check_per_month' => array_map(function ($a, $le) {
                        return $a - $le;
                    }, $monthlyAssetTotals, $monthlyLEPTotals),
                    'grand_balance_check' => $grandTotalAssets - $grandTotalLEP,
                ]
            ]);
        } catch (\Throwable $th) {
            return response()->json([
                'status' => false,
                'message' => $th->getMessage(),
            ], 500);
        }
    }

    public function profitAndLossSummary(Request $request)
    {
        try {
            $currency = Cache::remember('default_system_currency', 86400, function () {
                return Currency::where('default', true)->first();
            });
            if (isset($request->filter['currency_id'])) {
                $currency = Currency::findOrFail($request->filter['currency_id']);
            }

            $endDate = Carbon::parse($request->filter['end_date'] ?? Carbon::now())->format('Y-m-d');

            $income = Journal::query()
                ->join('chart_accounts as ca', 'ca.code', 'journals.account_code')
                ->join('account_types as at', 'at.id', 'ca.account_type_id')
                ->whereBranch($this->getBranch())
                ->filter($request->filter)
                ->where('journals.account_type_id', 4)
                ->where('journals.currency_id', $currency->id)
                ->select([
                    'ca.code as chart_account_code',
                    'ca.name_en as chart_account_name_en',
                    'ca.name_kh as chart_account_name_kh',
                    'at.id as account_type',
                    'at.name_en as account_type_name_en',
                    'at.name_kh as account_type_name_kh',
                    DB::raw("SUM(journals.balance) * -1 as total_amount")
                ])
                ->groupBy('ca.code', 'ca.name_en', 'ca.name_kh', 'at.id', 'at.name_en', 'at.name_kh')
                ->orderBy('at.id')
                ->orderBy('ca.code')
                ->get();

            $expense = Journal::query()
                ->join('chart_accounts as ca', 'ca.code', 'journals.account_code')
                ->join('account_types as at', 'at.id', 'ca.account_type_id')
                ->whereBranch($this->getBranch())
                ->filter($request->filter)
                ->where('journals.account_type_id', 5)
                ->where('journals.currency_id', $currency->id)
                ->select([
                    'ca.code as chart_account_code',
                    'ca.name_en as chart_account_name_en',
                    'ca.name_kh as chart_account_name_kh',
                    'at.id as account_type',
                    'at.name_en as account_type_name_en',
                    'at.name_kh as account_type_name_kh',
                    DB::raw("SUM(journals.balance) as total_amount")
                ])
                ->groupBy('ca.code', 'ca.name_en', 'ca.name_kh', 'at.id', 'at.name_en', 'at.name_kh')
                ->orderBy('at.id')
                ->orderBy('ca.code')
                ->get();

            // Preparing Final Result
            return response()->json([
                'status' => true,
                'data' => [
                    'currency' => $currency->show,
                    'selected_date' => KhmerDateHelper::getDate(Carbon::parse($endDate)->format('d/m/Y')),
                    'selected_branch' => $this->getBranch() == "*" ? "គ្រប់សាខា" : Branch::find($this->getBranch())->name_kh,
                    'incomes' => $income,
                    'expenses' => $expense,
                    'total_income' => $income->sum('total_amount'),
                    'total_expense' => $expense->sum('total_amount'),
                    'total_profit_and_loss' => $income->sum('total_amount') - $expense->sum('total_amount'),
                ],
            ]);
        } catch (\Throwable $th) {
            return response()->json([
                'status' => false,
                'message' => $th->getMessage(),
            ], 500);
        }
    }

    public function profitAndLossByBranch(Request $request)
    {
        try {
            $currency = Cache::remember('default_system_currency', 86400, function () {
                return Currency::where('default', true)->first();
            });
            if (isset($request->filter['currency_id'])) {
                $currency = Currency::findOrFail($request->filter['currency_id']);
            }
            $startDate = Carbon::parse($request->filter['start_date'] ?? Carbon::now())->format('Y-m-d');
            $endDate = Carbon::parse($request->filter['end_date'] ?? Carbon::now())->format('Y-m-d');

            $branch = Branch::query()
                ->join('journals as j', 'j.branch_id', 'branches.id')
                ->whereIn('j.account_type_id', [4, 5])
                ->whereBetween('j.journal_date', [$startDate, $endDate])
                ->select([
                    'branches.id as branch_id',
                    'branches.name_kh as branch_name',
                    'branches.region',
                    DB::raw("SUM(CASE WHEN j.account_type_id = 4 THEN j.balance * -1 ELSE 0 END) as income"),
                    DB::raw("SUM(CASE WHEN j.account_type_id = 5 THEN j.balance ELSE 0 END) as expense")
                ])
                ->groupBy('branches.id')
                ->orderBy('branches.region')
                ->orderBy('branches.id')
                ->get();

            // Preparing Final Result
            return response()->json([
                'status' => true,
                'data' => [
                    'currency' => $currency->show,
                    'selected_date' => KhmerDateHelper::getDate(Carbon::parse($endDate)->format('d/m/Y')),
                    'selected_branch' => $this->getBranch() == "*" ? "គ្រប់សាខា" : Branch::find($this->getBranch())->name_kh,
                    'start_date' => $startDate,
                    'end_date' => $endDate,
                    'list' => $branch,
                    'total_income' => $branch->sum('income'),
                    'total_expense' => $branch->sum('expense'),
                    'profit_loss' => $branch->sum('income') - $branch->sum('expense'),
                ],
            ]);
        } catch (\Throwable $th) {
            return response()->json([
                'status' => false,
                'message' => $th->getMessage(),
            ], 500);
        }
    }

    public function profitAndLossMonthly(Request $request)
    {
        try {

            $currency = Cache::remember('default_system_currency', 86400, function () {
                return Currency::where('default', true)->first();
            });
            if (isset($request->filter['currency_id'])) {
                $currency = Currency::findOrFail($request->filter['currency_id']);
            }

            // 1. Determine the target year. Use the year from the 'start_date'
            // filter, or default to the current year.

            $targetDate = Carbon::parse($request->filter['start_date'] ?? Carbon::now());

            // 2. Set the date range to the full calendar year of the target date.
            $startDate = Carbon::createFromDate($targetDate, 1, 1)->startOfYear();
            $endDate = $startDate->copy()->endOfYear();
            $branchId = $this->getBranch();

            // 3. Generate a list of all months in 'YYYY-MM' format for the period.
            $period = CarbonPeriod::create($startDate, '1 month', $endDate);

            $monthsKhmer = [];

            $months = [];
            foreach ($period as $date) {
                $monthsKhmer[] = KhmerDateHelper::getKhmerMonth(Carbon::parse($date)->format('d/m/Y'));
                $months[] = $date->format('Y-m');
            }

            // 4. Dynamically build the SELECT statements for SQL-based pivoting.
            $accountDetailsSelect = [
                'ca.code as chart_account_code',
                'ca.name_en as chart_account_name_en',
                'ca.name_kh as chart_account_name_kh',
            ];

            $incomeMonthlySelects = [];
            $expenseMonthlySelects = [];

            foreach ($months as $month) {
                // Use backticks (`) for the alias to handle the hyphen in 'YYYY-MM'.
                // Assumes a 'journal_date' column on the journals table.
                $incomeMonthlySelects[] = DB::raw("SUM(CASE WHEN DATE_FORMAT(journals.journal_date, '%Y-%m') = '{$month}' THEN journals.balance ELSE 0 END) * -1 as `{$month}`");
                $expenseMonthlySelects[] = DB::raw("SUM(CASE WHEN DATE_FORMAT(journals.journal_date, '%Y-%m') = '{$month}' THEN journals.balance ELSE 0 END) as `{$month}`");
            }

            // 5. Construct the full select arrays.
            $incomeSelects = array_merge(
                $accountDetailsSelect,
                $incomeMonthlySelects,
                [DB::raw("SUM(journals.balance) * -1 as total_amount")]
            );
            $expenseSelects = array_merge(
                $accountDetailsSelect,
                $expenseMonthlySelects,
                [DB::raw("SUM(journals.balance) as total_amount")]
            );

            // 6. Define a base query for joins, date range, and grouping.
            $baseQuery = Journal::query()
                ->join('chart_accounts as ca', 'ca.code', 'journals.account_code')
                ->whereBetween('journals.journal_date', [$startDate, $endDate])
                ->where('currency_id', $currency->id)
                ->groupBy('ca.code', 'ca.name_en', 'ca.name_kh')
                ->orderBy('ca.code');

            if ($branchId) {
                $baseQuery->whereBranch($branchId);
            }

            // 7. Execute queries to fetch the pre-pivoted income and expense data.
            $incomeData = (clone $baseQuery)
                ->where('journals.account_type_id', 4)
                ->select($incomeSelects)
                ->get();

            $expenseData = (clone $baseQuery)
                ->where('journals.account_type_id', 5)
                ->select($expenseSelects)
                ->get();

            // 8. Helper function to format the SQL-pivoted data into the final nested array structure.
            $formatPivotedData = function ($data, $months) {
                $results = [];
                foreach ($data as $row) {
                    $monthlyAmounts = [];
                    foreach ($months as $month) {
                        $monthlyAmounts[$month] = (float)($row->{$month} ?? 0.00);
                    }

                    $results[] = [
                        'chart_account_code' => $row->chart_account_code,
                        'chart_account_name_en' => $row->chart_account_name_en,
                        'chart_account_name_kh' => $row->chart_account_name_kh,
                        'monthly_amounts' => $monthlyAmounts,
                        'total' => (float)$row->total_amount,
                    ];
                }
                return $results;
            };

            // 9. Transform the raw data into the final, structured format.
            $pivotedIncomes = $formatPivotedData($incomeData, $months);
            $pivotedExpenses = $formatPivotedData($expenseData, $months);

            // 10. Calculate summary totals for each month and the grand totals.
            $monthlyIncomeTotals = array_fill_keys($months, 0.00);
            foreach ($pivotedIncomes as $income) {
                foreach ($income['monthly_amounts'] as $month => $amount) {
                    $monthlyIncomeTotals[$month] += $amount;
                }
            }

            $monthlyExpenseTotals = array_fill_keys($months, 0.00);
            foreach ($pivotedExpenses as $expense) {
                foreach ($expense['monthly_amounts'] as $month => $amount) {
                    $monthlyExpenseTotals[$month] += $amount;
                }
            }

            $monthlyPnlTotals = array_fill_keys($months, 0.00);
            foreach ($months as $month) {
                $monthlyPnlTotals[$month] = $monthlyIncomeTotals[$month] - $monthlyExpenseTotals[$month];
            }

            // 11. Prepare the final structured data for the response.
            return response()->json([
                'status' => true,
                'data' => [
                    'selected_date' => KhmerDateHelper::getDate(Carbon::now()->format('d/m/Y')),
                    'selected_branch' => $this->getBranch() == "*" ? "គ្រប់សាខា" : Branch::find($this->getBranch())->name_kh,
                    'report_info' => [
                        'start_date' => $startDate->format('d-M-Y'),
                        'end_date' => $endDate->format('d-M-Y'),
                        'selected_branch' => $branchId ? (Branch::find($branchId)->name_kh ?? 'Unknown Branch') : "គ្រប់សាខា", // "All Branches"
                    ],
                    'currency' => $currency->show,
                    'months_khmer' => $monthsKhmer,
                    'this_year' => $startDate->format('Y'),
                    'months' => $months,
                    'incomes' => $pivotedIncomes,
                    'expenses' => $pivotedExpenses,
                    'net_income' => [],
                    'summary' => [
                        'income_per_month' => $monthlyIncomeTotals,
                        'expense_per_month' => $monthlyExpenseTotals,
                        'pnl_per_month' => $monthlyPnlTotals,
                        'grand_total_income' => array_sum($monthlyIncomeTotals),
                        'grand_total_expense' => array_sum($monthlyExpenseTotals),
                        'grand_total_profit_and_loss' => array_sum($monthlyPnlTotals),
                    ]
                ]
            ]);
        } catch (\Throwable $th) {
            // Basic error handling.
            return response()->json([
                'status' => false,
                'message' => $th->getMessage(),
            ], 500);
        }
    }

    public function profitAndLossYearly(Request $request)
    {
        try {
            $currency = Cache::remember('default_system_currency', 86400, function () {
                return Currency::where('default', true)->first();
            });
            if (isset($request->filter['currency_id'])) {
                $currency = Currency::findOrFail($request->filter['currency_id']);
            }

            $thisYear = Carbon::now()->year;
            $years = [$thisYear, $thisYear - 1, $thisYear - 2];

            $income = Journal::query()
                ->select([
                    'ca.name_kh as account_name_kh',
                    'ca.name_en as account_name_en',
                    'ca.code as account_code',
                    DB::raw("SUM(CASE WHEN YEAR(journals.journal_date) = '" . $years[0] . "' THEN journals.balance ELSE 0 END) * -1 as total_year1"),
                    DB::raw("SUM(CASE WHEN YEAR(journals.journal_date) = '" . $years[1] . "' THEN journals.balance ELSE 0 END) * -1 as total_year2"),
                    DB::raw("SUM(CASE WHEN YEAR(journals.journal_date) = '" . $years[2] . "' THEN journals.balance ELSE 0 END) * -1 as total_year3"),
                ])
                ->join('chart_accounts as ca', 'ca.code', '=', 'journals.account_code')
                ->where('ca.account_type_id', 4)
                ->whereIn(DB::raw('YEAR(journals.journal_date)'), $years)
                ->whereBranch($this->getBranch())
                ->where('journals.currency_id', $currency->id)
                ->groupBy('ca.name_kh', 'ca.code')
                ->orderBy('ca.code')
                ->get();

            $expense = Journal::query()
                ->select([
                    'ca.name_kh as account_name_kh',
                    'ca.name_en as account_name_en',
                    'ca.code as account_code',
                    DB::raw("SUM(CASE WHEN YEAR(journals.journal_date) = '" . $years[0] . "' THEN journals.balance ELSE 0 END) as total_year1"),
                    DB::raw("SUM(CASE WHEN YEAR(journals.journal_date) = '" . $years[1] . "' THEN journals.balance ELSE 0 END) as total_year2"),
                    DB::raw("SUM(CASE WHEN YEAR(journals.journal_date) = '" . $years[2] . "' THEN journals.balance ELSE 0 END) as total_year3"),
                ])
                ->join('chart_accounts as ca', 'ca.code', '=', 'journals.account_code')
                ->where('ca.account_type_id', 5)
                ->whereIn(DB::raw('YEAR(journals.journal_date)'), $years)
                ->whereBranch($this->getBranch())
                ->where('journals.currency_id', $currency->id)
                ->groupBy('ca.name_kh', 'ca.code')
                ->orderBy('ca.code')
                ->get();

            return response()->json([
                'status' => true,
                'data' => [
                    'selected_date' => KhmerDateHelper::getDate(Carbon::now()->format('d/m/Y')),
                    'selected_branch' => $this->getBranch() == "*" ? "គ្រប់សាខា" : Branch::find($this->getBranch())->name_kh,
                    'currency' => $currency->show,
                    'year' => $years,
                    'incomes' => $income,
                    'expenses' => $expense,

                    'total_incomes' => [
                        'total_year1' => $income->sum('total_year1'),
                        'total_year2' => $income->sum('total_year2'),
                        'total_year3' => $income->sum('total_year3'),
                    ],
                    'total_expenses' => [
                        'total_year1' => $expense->sum('total_year1'),
                        'total_year2' => $expense->sum('total_year2'),
                        'total_year3' => $expense->sum('total_year3'),
                    ],
                    'total_pnl' => [
                        'total_year1' => $income->sum('total_year1') - $expense->sum('total_year1'),
                        'total_year2' => $income->sum('total_year2') - $expense->sum('total_year2'),
                        'total_year3' => $income->sum('total_year3') - $expense->sum('total_year3'),
                    ]
                ],
            ]);
        } catch (\Throwable $th) {
            // Basic error handling.
            return response()->json([
                'status' => false,
                'message' => $th->getMessage(),
            ], 500);
        }
    }

    public function expenseSummary(Request $request)
    {
        try {
            $currency = Cache::remember('default_system_currency', 86400, function () {
                return Currency::where('default', true)->first();
            });
            if (isset($request->filter['currency_id'])) {
                $currency = Currency::findOrFail($request->filter['currency_id']);
            }

            $endDate = Carbon::parse($request->filter['end_date'] ?? Carbon::now())->format('Y-m-d');

            $expense = Journal::query()
                ->with([
                    'chartAccount.accountType',
                    'person'
                ])
                ->whereBranch($this->getBranch())
                ->filter($request->filter)
                ->where('journals.account_type_id', 5)
                ->where('journals.currency_id', $currency->id)
                ->get();

            // Preparing Final Result
            return response()->json([
                'status' => true,
                'data' => [
                    'currency' => $currency->show,
                    'selected_date' => KhmerDateHelper::getDate(Carbon::parse($endDate)->format('d/m/Y')),
                    'selected_branch' => $this->getBranch() == "*" ? "គ្រប់សាខា" : Branch::find($this->getBranch())->name_kh,
                    'expenses' => $expense,
                    'total_expense' => $expense->sum('balance'),
                ],
            ]);
        } catch (\Throwable $th) {
            return response()->json([
                'status' => false,
                'message' => $th->getMessage(),
            ], 500);
        }
    }

    public function branchPerformance(Request $request)
    {
    }

    public function theExecutiveSummary(Request $request)
    {
        try {
            $currency = Cache::remember('default_system_currency', 86400, function () {
                return Currency::where('default', true)->first();
            });
            if (isset($request->filter['currency_id'])) {
                $currency = Currency::findOrFail($request->filter['currency_id']);
            }
            $startDate = Carbon::parse($request->filter['start_date'] ?? Carbon::now())->format('Y-m-d');
            $endDate = Carbon::parse($request->filter['end_date'] ?? Carbon::now())->format('Y-m-d');

            $settings = JournalSetting::whereIn(
                'key',
                [
                    'cash_on_hand',
                    'cash_in_bank'
                ]
            )->pluck('value', 'key');
            $report = [];

            $branches = Branch::query()
                ->select([
                    'id',
                    'name_kh',
                    'name_en',
                    'region'
                ])
                ->orderBy('branches.region')
                ->orderBy('branches.id')
                ->get();

            $incomeExpense = Journal::query()
                ->whereIn('account_type_id', [4, 5])
                ->whereIn('journal_date', [$startDate, $endDate])
                ->select([
                    'branch_id',
                    'account_type_id',
                    'journal_date',
                    DB::raw('SUM(balance) as balance')
                ])
                ->groupBy('branch_id', 'account_type_id', 'journal_date')
                ->get();

            $balancesStart = Journal::whereIn('account_code', [$settings['cash_on_hand'], $settings['cash_in_bank']])
                ->where('journal_date', '<=', $startDate)
                ->select('branch_id', 'account_code', DB::raw('SUM(balance) as balance'))
                ->groupBy('branch_id', 'account_code')
                ->get();

            $balancesEnd = Journal::whereIn('account_code', [$settings['cash_on_hand'], $settings['cash_in_bank']])
                ->where('journal_date', '<=', $endDate)
                ->select('branch_id', 'account_code', DB::raw('SUM(balance) as balance'))
                ->groupBy('branch_id', 'account_code')
                ->get();

            $num = 1;
            foreach ($branches as $branch) {


                $startDateData = [
    
                    'income' => $incomeExpense->where('branch_id', $branch->id)
                            ->where('journal_date', $startDate)
                            ->where('account_type_id', 4)
                            ->sum('balance') * -1,
                    'expense' => $incomeExpense->where('branch_id', $branch->id)
                        ->where('journal_date', $startDate)
                        ->where('account_type_id', 5)
                        ->sum('balance'),
                    'cash' => $balancesStart->where('account_code', $settings['cash_on_hand'])
                        ->where('branch_id', $branch->id)
                        ->sum('balance'),
                    'bank' => $balancesStart->where('account_code', $settings['cash_in_bank'])
                        ->where('branch_id', $branch->id)
                        ->sum('balance'),
                ];
                $endDateData = [
                    'income' => $incomeExpense->where('branch_id', $branch->id)
                            ->where('journal_date', $endDate)
                            ->where('account_type_id', 4)
                            ->sum('balance') * -1,
                    'expense' => $incomeExpense->where('branch_id', $branch->id)
                        ->where('journal_date', $endDate)
                        ->where('account_type_id', 5)
                        ->sum('balance'),
                    'cash' => $balancesEnd->where('account_code', $settings['cash_on_hand'])
                        ->where('branch_id', $branch->id)
                        ->sum('balance'),
                    'bank' => $balancesEnd->where('account_code', $settings['cash_in_bank'])
                        ->where('branch_id', $branch->id)
                        ->sum('balance'),
                ];


                $report[$num] = [
                    'branch' => $branch,
                    'date' => [
                        $startDate => $startDateData,
                        $endDate => $endDateData
                    ],
                    'compare' => [
                
                        'receive' => ($endDateData['receive'] ?? 0) - ($startDateData['receive'] ?? 0),
                        'income' => ($endDateData['income'] ?? 0) - ($startDateData['income'] ?? 0),
                        'expense' => ($endDateData['expense'] ?? 0) - ($startDateData['expense'] ?? 0),
                        'profit_loss' => (($endDateData['income'] ?? 0) - ($endDateData['expense'] ?? 0)) - (($startDateData['income'] ?? 0) - ($startDateData['expense'] ?? 0)),
                        'cash' => ($endDateData['cash'] ?? 0) - ($startDateData['cash'] ?? 0),
                        'bank' => ($endDateData['bank'] ?? 0) - ($startDateData['bank'] ?? 0),
                        'total_amount' => (($endDateData['cash'] ?? 0) + ($endDateData['bank'] ?? 0)) - (($startDateData['cash'] ?? 0) + ($startDateData['bank'] ?? 0))
                    ]
                ];
                $num++;
            }


            // Preparing Final Result
            return response()->json([
                'status' => true,
                'data' => [
                    'currency' => $currency->show,
                    'selected_date' => KhmerDateHelper::getDate(Carbon::parse($endDate)->format('d/m/Y')),
                    'selected_branch' => $this->getBranch() == "*" ? "គ្រប់សាខា" : Branch::find($this->getBranch())->name_kh,
                    'start_date' => $startDate,
                    'end_date' => $endDate,
                    'list' => $report,
                ],
            ]);
        } catch (\Throwable $th) {
            return response()->json([
                'status' => false,
                'message' => $th->getMessage(),
            ], 500);
        }
    }
}
