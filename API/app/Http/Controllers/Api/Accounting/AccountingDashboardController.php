<?php

namespace App\Http\Controllers\Api\Accounting;

use App\Http\Controllers\Controller;
use App\Models\Currency;
use App\Models\Journal;
use App\Models\JournalSetting;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Carbon\CarbonPeriod;
use Illuminate\Support\Facades\DB;

class AccountingDashboardController extends Controller
{
    public function summary(Request $request)
    {
        try {

            $cashOnHand = Cache::remember('default_cash_on_hand', 86400, function () {
                return JournalSetting::where('key', 'cash_on_hand')->value('value');
            });

            $cashInBank = Cache::remember('default_cash_in_bank', 86400, function () {
                return JournalSetting::where('key', 'cash_in_bank')->value('value');
            });

            $now = Carbon::now();
            $balances = Journal::query()
                ->selectRaw('account_code, SUM(balance) as total_balance')
                ->whereIn('account_code', [$cashOnHand, $cashInBank])
                ->whereBranch($this->getBranch())
                ->groupBy('account_code')
                ->get()
                ->keyBy('account_code');

            $cashOnHandAmount = $balances->get($cashOnHand)?->total_balance ?? 0;
            $cashInBankAmount = $balances->get($cashInBank)?->total_balance ?? 0;


            $expenses = Journal::query()
                ->selectRaw('SUM(balance) as total_balance')
                ->where('account_type_id', 5)
                ->whereBranch($this->getBranch())
                ->whereBetween('journals.journal_date', [$now, $now])
                ->first();

            return response()->json([
                'status' => true,
                'data' => [
                    'cash_on_hand' => $cashOnHandAmount,
                    'cash_in_bank' => $cashInBankAmount,
                    'withdraw_deposit' => 0,
                    'expenses' => ($expenses->total_balance ?? 0),
                ]
            ]);
        } catch (\Throwable $th) {
            return response()->json([
                'status' => false,
                'message' => $th->getMessage()
            ], 500);
        }
    }

    public function incomeExpenseProfit(Request $request)
    {
        try {
            $currency = Cache::remember('default_system_currency', 86400, function () {
                return Currency::where('default', true)->first();
            });
            if (isset($request->filter['currency_id'])) {
                $currency = Currency::findOrFail($request->filter['currency_id']);
            }
            $branchId = $request->branch_id;

            $year = $request->year ?? now()->year;

// Create start date (January 1st of the selected year)
            $startDate = Carbon::createFromDate($year, 1, 1)->startOfDay();
            $endDate = $startDate->copy()->endOfYear();
            $period = CarbonPeriod::create($startDate, '1 month', $endDate);

            $monthSort = [];
            $months = [];
            foreach ($period as $date) {
                $monthSort[] = $date->format('m');
                $months[] = $date->format('Y-m');
            }

            $incomeMonthlySelects = [];
            $expenseMonthlySelects = [];
            foreach ($months as $month) {
                $incomeMonthlySelects[] = DB::raw("SUM(CASE WHEN DATE_FORMAT(journals.journal_date, '%Y-%m') = '{$month}' THEN journals.balance ELSE 0 END) * -1 as `{$month}`");
                $expenseMonthlySelects[] = DB::raw("SUM(CASE WHEN DATE_FORMAT(journals.journal_date, '%Y-%m') = '{$month}' THEN journals.balance ELSE 0 END) as `{$month}`");
            }

            // Construct the full select arrays.
            $incomeSelects = array_merge(
                $incomeMonthlySelects,
                [DB::raw("SUM(journals.balance) * -1 as total_amount")]
            );
            $expenseSelects = array_merge(
                $expenseMonthlySelects,
                [DB::raw("SUM(journals.balance) as total_amount")]
            );

            $baseQuery = Journal::query()
                ->whereBetween('journals.journal_date', [$startDate, $endDate])
                ->where('currency_id', $currency->id)
                ->whereBranch(($this->getBranch()));

            if ($branchId) {
                $baseQuery->whereBranch($branchId);
            }

            // Execute queries to fetch the income and expense data without grouping by account type
            $incomeRow = (clone $baseQuery)
                ->where('journals.account_type_id', 4)
                ->select($incomeMonthlySelects) // Only select monthly sums
                ->first(); // Get the single aggregated row

            $expenseRow = (clone $baseQuery)
                ->where('journals.account_type_id', 5)
                ->select($expenseMonthlySelects) // Only select monthly sums
                ->first(); // Get the single aggregated row

            // Extract values as a flat array for income and expense
            $incomeValues = [];
            $expenseValues = [];
            $profitValues = [];

            foreach ($months as $month) {
                $incomeValue = (float)($incomeRow->{$month} ?? 0.00);
                $expenseValue = (float)($expenseRow->{$month} ?? 0.00);

                $incomeValues[] = $incomeValue;
                $expenseValues[] = $expenseValue;
                $profitValues[] = $incomeValue - $expenseValue;
            }

            return response()->json([
                'status' => true,
                'data' => [
                    'month_sort' => $monthSort,
                    'month' => array_map(fn($m) => Carbon::createFromFormat('Y-m', $m)->format('M'), $months), // Format months for display
                    'income' => $incomeValues,
                    'expense' => $expenseValues,
                    'profit' => $profitValues,
                ]
            ]);
        } catch (\Throwable $th) {
            return response()->json([
                'status' => false,
                'message' => $th->getMessage()
            ], 500);
        }
    }
}
