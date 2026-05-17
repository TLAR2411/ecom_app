<?php

namespace App\Http\Controllers\Api\Stock;

use App\Enum\Journal\JournalCreateFormEnum;
use App\Enum\Journal\JournalTypeEnum;
use App\Enum\Purchase\PurchaseStatusEnum;
use App\Enum\Sale\SaleStatusEnum;
use App\Http\Controllers\Controller;
use App\Models\ChartAccount;
use App\Models\Customer;
use App\Models\CustomerSetting;
use App\Models\Journal;
use App\Models\JournalSetting;
use App\Models\Sale;
use App\Models\SalePayment;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SalePaymentController extends Controller
{
    public function store(Request $request)
    {
        DB::beginTransaction();
        try {
            $sale = Sale::findOrFail($request->id);
            $sale->paid_amount += (float)$request->payment_amount;
            $sale->status = (float)$request->payment_amount == ((float)$request->grand_total_amount - (float)$request->paid_amount) ? SaleStatusEnum::CLOSED : SaleStatusEnum::PENDING;
            $sale->save();

            $code = $this->getBranchSymbol() . "-SP-" . Carbon::now()->format('ymdhis');

            SalePayment::create([
                'code' => $code,
                'branch_id' => $this->getBranch(),
                'sale_id' => $request->id,
                'customer_id' => $request->customer_id,
                'currency_id' => $request->currency_id,
                'payment_date' => Carbon::parse($request->payment_date)->format('Y-m-d'),
                'payment_amount' => $request->payment_amount,
                'payment_method' => $request->payment_method,
                'status' => (float)$request->payment_amount == ((float)$request->grand_total_amount - (float)$request->paid_amount) ? 1 : 0,
                'description' => $request->description,
                'reference' => $sale->code,
            ]);

            $journalCode = "JNL-" . $this->getBranchSymbol() . Carbon::now()->format("ymd") . strtoupper(substr(Str::uuid(), -4));
            $journalEntries = [];

            $cash = Cache::remember('cash_on_hand', 86400, function () {
                return JournalSetting::where('key', 'cash_on_hand')->value('value');
            });
            $cashAccountType = ChartAccount::where('code', $cash)->first();

            $bill = Cache::remember('accounts_receivable', 86400, function () {
                return CustomerSetting::where('key', 'accounts_receivable')->value('value');
            });
            $billAccountType = ChartAccount::where('code', $bill)->first();
            $customer = Customer::query()
                ->findOrFail($request->customer_id);

            $journalEntries[] = [
                'code' => $journalCode,
                'branch_id' => $this->getBranch(),
                'currency_id' => $sale->currency_id,
                'account_code' => $bill,
                'account_type_id' => $billAccountType->account_type_id,
                'credit' => $request->payment_amount,
                'balance' => $request->payment_amount > 0 ? -abs($request->payment_amount) : 0,

                'journal_date' => Carbon::parse($request->payment_date)->format('Y-m-d'),
                'journal_type' => JournalTypeEnum::SALE_PAYMENT,
                'reference' => $code,
                'customer_id' => $request->customer_id,
                'class_id' => $sale->class_id,
                'create_form' => JournalCreateFormEnum::CREATE_SALE_PAYMENTS,
                'description' => $customer->name_kh . ' បានទូទាត់ប្រាក់ '
            ];
            $journalEntries[] = [
                'code' => $journalCode,
                'branch_id' => $this->getBranch(),
                'currency_id' => $sale->currency_id,
                'account_code' => $cash,
                'account_type_id' => $cashAccountType->account_type_id,
                'debit' => $request->payment_amount,
                'balance' => $request->payment_amount,
                'journal_date' => Carbon::parse($request->payment_date)->format('Y-m-d'),
                'journal_type' => JournalTypeEnum::SALE_PAYMENT,
                'reference' => $code,
                'customer_id' => $request->customer_id,
                'class_id' => $sale->class_id,
                'create_form' => JournalCreateFormEnum::CREATE_SALE_PAYMENTS,
                'description' => $customer->name_kh . ' បានទូទាត់ប្រាក់ '
            ];

            foreach ($journalEntries as $item) {
                Journal::create($item);
            }

            DB::commit();
            return response()->json([
                'status' => true,
                'message' => 'Successful create payment',
            ]);
        } catch (\Throwable $th) {
            DB::rollBack();
            return response()->json([
                'status' => false,
                'message' => $th->getMessage()
            ]);
        }
    }
}
