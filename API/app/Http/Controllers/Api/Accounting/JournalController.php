<?php

namespace App\Http\Controllers\Api\Accounting;

use App\Http\Controllers\Controller;
use App\Http\Requests\Journal\StoreJournalRequest;
use App\Http\Resources\DataTableResource;
use App\Models\ChartAccount;
use App\Models\CloseEntry;
use App\Models\Journal;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class JournalController extends Controller
{


    public function all(Request $request)
    {
    }

    public function showDetail(Request $request)
    {
        try {
            $filters = $request->filter;
            $branchId = $this->getBranch();
            $data = ChartAccount::query()
                ->select([
                    'chart_accounts.name_kh as account_name',
                    'chart_accounts.code as account_code',
                    DB::raw('COALESCE(SUM(j.balance),0) as balance'),
                ])
                ->leftJoin('journals as j', function ($join) use ($filters, $branchId) {
                    $join->on('chart_accounts.code', '=', 'j.account_code')
                        ->whereNull('j.deleted_at'); // Handle soft deletes on the joined table here.

                    // Add optional filters to the JOIN condition, not to the main WHERE clause.
                    if (!empty($filters['person_id'])) {
                        $join->where('j.person_id', $filters['person_id']);
                    }

                    if (!empty($filters['start_date'])) {
                        $join->whereDate('j.journal_date', '>=', $filters['start_date']);
                    }

                    if (!empty($filters['end_date'])) {
                        $join->whereDate('j.journal_date', '<=', $filters['end_date']);
                    }

                    if ($branchId != '*') {
                        $join->where('j.branch_id', $branchId);
                    }

                    if ($branchId == '*' && Auth::user()->manage_branch == 2) {
                        $join->join('user_branch as ub', 'ub.branch_id', 'j.branch_id')
                            ->where('ub.user_id', Auth::id());
                    }
                })
                ->where('chart_accounts.code', $filters['account_code'])
                ->groupBy([
                    'chart_accounts.code',
                    'chart_accounts.name_kh',
                ])
                ->first();

            return response()->json([
                'status' => true,
                'data' => $data,
            ]);
        } catch (\Throwable $th) {
            return response()->json([
                'status' => false,
                'message' => $th->getMessage(),
            ], 500);
        }
    }

    public function show(Request $request)
    {
        try {
            $journals = Journal::where('code', $request->code)->orderBy('id')->get();
            $transactions = [];

            foreach ($journals as $item) {
                $transactions[] = [
                    'id' => $item->id,
                    'account_code' => $item->account_code,
                    'account_type_id' => $item->account_type_id,
                    'credit_amount' => (float)$item->credit,
                    'debit_amount' => (float)$item->debit,
                    'description' => $item->description,
                ];
            }

            $journals = [
                'code' => $journals[0]->code,
                'branch_id' => $journals[0]->selected_branch_id,
                'transactions' => $transactions,
                'journal_date' => $journals[0]->journal_date,
                'reference' => $journals[0]->reference,
                'currency_id' => $journals[0]->currency_id,
                'customer_id' => $journals[0]->term_value ?? null,
                'person_id' => $journals[0]->person_id ?? null,
                'class_id' => $journals[0]->class_id ?? null,
            ];

            return response()->json([
                'status' => true,
                'data' => $journals,
            ]);
        } catch (\Throwable $th) {
            return response()->json([
                'status' => false,
                'message' => $th->getMessage(),
            ], 500);
        }
    }

    public function list(Request $request)
    {
        $result['status'] = 200;
        try {
            $journals = Journal::query()
                ->with(['chartAccount.accountType', 'currency', 'accountant', 'journalClass', 'person'])
                ->filter($request->filter)
                ->whereBranch($this->getBranch())
                ->orderByDesc('journal_date')
                ->orderByDesc('code')
                ->orderByDesc('id')
                ->paginate($request->limit);
            $journals = DataTableResource::collection($journals)->response()->getData(true);
            $result['data'] = $journals;
        } catch (\Throwable $th) {
            $result['status'] = 500;
            $result['message'] = $th->getMessage();
        }

        return response()->json($result);
    }

    public function listIncome(Request $request)
    {
        $result['status'] = 200;
        try {
            $journals = Journal::query()
                ->with(['chartAccount.accountType', 'currency', 'accountant', 'journalClass', 'person', 'dualCode'])
                ->filter($request->filter)
                ->whereBranch($this->getBranch())
                ->where('account_type_id', 4)
                ->orderBy('id', 'desc')
                ->paginate($request->limit);
            $journals = DataTableResource::collection($journals)->response()->getData(true);
            $result['data'] = $journals;
        } catch (\Throwable $th) {
            $result['status'] = 500;
            $result['message'] = $th->getMessage();
        }

        return response()->json($result);
    }

    public function listExpense(Request $request)
    {
        $result['status'] = 200;
        try {
            $journals = Journal::query()
                ->with(['chartAccount.accountType', 'currency', 'accountant', 'journalClass', 'person', 'dualCode'])
                ->filter($request->filter)
                ->whereBranch($this->getBranch())
                ->where('account_type_id', 5)
                ->orderBy('id', 'desc')
                ->paginate($request->limit);
            $journals = DataTableResource::collection($journals)->response()->getData(true);
            $result['data'] = $journals;
        } catch (\Throwable $th) {
            $result['status'] = 500;
            $result['message'] = $th->getMessage();
        }

        return response()->json($result);
    }

    public function store(StoreJournalRequest $request)
    {

        DB::beginTransaction();
        try {

            $date = Carbon::parse($request->journal_date ?? now());

            $countRecord = Journal::where('branch_id', $this->getBranch())
                ->whereDate('journal_date', $date)
                ->where('journal_type', 2)
                ->orderByDesc('created_at')
                ->first();

            if ($countRecord) {

                $lastThree = substr($countRecord->code, -3);

                $lastThree = (int)$lastThree + 1;
            } else {
                $lastThree = 1;
            }

            $code = $this->getBranchSymbol() . "-" . $date->format('ymd') . str_pad(($lastThree), 3, '0', STR_PAD_LEFT);

            $insert = $request->transactions;

            foreach ($insert as $item) {
                if (!empty($item['account_code'])) {
                    Journal::create([
                        'code' => $code,
                        'branch_id' => $this->getBranch(),
                        'account_code' => $item['account_code'] ?? null,
                        'account_type_id' => $item['account_type_id'] ?? null,
                        'debit' => $item['debit_amount'] ?? 0,
                        'credit' => $item['credit_amount'] ?? 0,
                        'balance' => $item['debit_amount'] > 0 ? abs($item['debit_amount']) : -abs($item['credit_amount']),
                        'journal_date' => $date,
                        'reference' => $request->reference,
                        'description' => $item['description'],
                        'currency_id' => $request->currency_id ?? 1,
                        'person_id' => $request->person_id,
                        'class_id' => $request->class_id,
                    ]);
                }
            }
            DB::commit();

            return response()->json([
                'status' => true,
                'message' => 'Successfully create journal!',
            ]);
        } catch (\Throwable $th) {
            DB::rollBack();

            return response()->json([
                'status' => false,
                'message' => $th->getMessage(),
            ], 500);
        }
    }

    public function update(Request $request)
    {
        DB::beginTransaction();
        try {
            $journalData = Journal::where('code', $request->code)->first();
            $branchId = $journalData->branch_id;

            $insert = $request->transactions;
            $ids = collect($request->transactions)->pluck('id')->filter()->toArray();

            Journal::whereNotIn('id', $ids)->where('code', $request->code)->delete();
            $code = $journalData->code;
            if (Carbon::parse($journalData->journal_date)->format('Y-m-d') != Carbon::parse($request->journal_date)->format('Y-m-d')) {
                $countRecord = Journal::where('branch_id', $this->getBranch())
                    ->whereDate('journal_date', Carbon::parse($request->journal_date)->format('Y-m-d'))
                    ->where('journal_type', 2)
                    ->orderByDesc('created_at')
                    ->first();

                if ($countRecord) {
                    $lastThree = substr($countRecord->code, -3);
                    $lastThree = (int)$lastThree + 1;
                } else {
                    $lastThree = 1;
                }

                $code = $this->getBranchSymbol() . "-" . Carbon::parse($request->journal_date)->format('ymd') . str_pad(($lastThree), 3, '0', STR_PAD_LEFT);
            }

            foreach ($insert as $item) {
                if (!empty($item['account_code']) && (!empty($item['debit_amount']) || !empty($item['credit_amount']))) {
                    if ($item['debit_amount'] > 0 || $item['credit_amount'] > 0) {
                        Journal::updateOrCreate([
                            'id' => $item['id'],
                        ], [
                            'code' => $code,
                            'branch_id' => $branchId,
                            'account_code' => $item['account_code'],
                            'account_type_id' => $item['account_type_id'],
                            'debit' => $item['debit_amount'] ?? 0,
                            'credit' => $item['credit_amount'] ?? 0,
                            'balance' => $item['debit_amount'] > 0 ? abs($item['debit_amount']) : -abs($item['credit_amount']),
                            'journal_date' => Carbon::parse($request->journal_date),
                            'reference' => $request->reference,
                            'description' => $item['description'],
                            'currency_id' => $request->currency_id ?? 1,
                            'person_id' => $request->person_id,
                            'class_id' => $request->class_id,
                        ]);
                    }
                }
            }

            DB::commit();

            return response()->json([
                'status' => true,
                'message' => 'Successfully update journal!',
            ]);
        } catch (\Throwable $th) {
            DB::rollBack();

            return response()->json([
                'status' => false,
                'message' => $th->getMessage(),
            ], 500);
        }
    }

    public function delete(Request $request)
    {
        try {
            if (!empty($request->id)) {
                Journal::destroy($request->id);
            } elseif (!empty($request->code)) {
                $journal = Journal::where('code', $request->code)->first();

                if ($journal->journal_type == 1) {
                    $closeEntry = CloseEntry::where('code', $journal->reference)->first();
                    if ($closeEntry) {
                        $closeEntry->delete();
                    }
                }
                Journal::where('code', $request->code)->delete();
            }

            DB::commit();

            return response()->json([
                'status' => true,
                'message' => 'Successfully delete journal!',
            ]);
        } catch (\Throwable $th) {
            DB::rollBack();

            return response()->json([
                'status' => false,
                'message' => $th->getMessage(),
            ], 500);
        }
    }
}
