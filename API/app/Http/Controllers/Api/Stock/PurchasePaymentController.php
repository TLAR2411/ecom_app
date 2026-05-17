<?php

namespace App\Http\Controllers\Api\Stock;

use App\Enum\Journal\JournalCreateFormEnum;
use App\Enum\Journal\JournalTypeEnum;
use App\Enum\Purchase\PurchaseStatusEnum;
use App\Http\Controllers\Controller;
use App\Models\ChartAccount;
use App\Models\Journal;
use App\Models\JournalSetting;
use App\Models\Purchase;
use App\Models\PurchasePayment;
use App\Models\StockSetting;
use App\Models\Supplier;
use App\Models\SupplierSetting;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PurchasePaymentController extends Controller
{
    public function store(Request $request)
    {
        DB::beginTransaction();
        try {
            $purchase = Purchase::findOrFail($request->id);
            $purchase->paid_amount += (float)$request->payment_amount;
            $purchase->status = (float)$request->payment_amount == ((float)$request->grand_total_amount - (float)$request->paid_amount) ? PurchaseStatusEnum::CLOSED : PurchaseStatusEnum::PENDING;
            $purchase->save();

            $code = $this->getBranchSymbol() . "-PPAY" . Carbon::now()->format('ymdhis');

            PurchasePayment::create([
                'code' => $code,
                'branch_id' => $this->getBranch(),
                'purchase_id' => $request->id,
                'supplier_id' => $request->supplier_id,
                'currency_id' => $request->currency_id,
                'payment_date' => Carbon::parse($request->payment_date)->format('Y-m-d'),
                'payment_amount' => $request->payment_amount,
                'payment_method' => $request->payment_method,
                'status' => (float)$request->payment_amount == ((float)$request->grand_total_amount - (float)$request->paid_amount) ? 1 : 0,
                'description' => $request->description,
                'reference' => $purchase->code,
            ]);

            $journalCode = $this->getBranchSymbol() . "-JNL" . Carbon::now()->format("ymd") . strtoupper(substr(Str::uuid(), -4));
            $journalEntries = [];

            $cash = Cache::remember('cash_on_hand', 86400, function () {
                return JournalSetting::where('key', 'cash_on_hand')->value('value');
            });
            $cashAccountType = ChartAccount::where('code', $cash)->first();

            $bill = Cache::remember('accounts_payable', 86400, function () {
                return SupplierSetting::where('key', 'accounts_payable')->value('value');
            });
            $billAccountType = ChartAccount::where('code', $bill)->first();
            $supplier = Supplier::query()
                ->findOrFail($request->supplier_id);

            $journalEntries[] = [
                'code' => $journalCode,
                'branch_id' => $this->getBranch(),
                'currency_id' => $purchase->currency_id,
                'account_code' => $bill,
                'account_type_id' => $billAccountType->account_type_id,
                'debit' => $request->payment_amount,
                'balance' => $request->payment_amount,
                'journal_date' => Carbon::parse($request->payment_date)->format('Y-m-d'),
                'journal_type' => JournalTypeEnum::PURCHASE_PAYMENT,
                'reference' => $code,
                'supplier_id' => $request->supplier_id,
                'class_id' => $purchase->class_id,
                'create_form' => JournalCreateFormEnum::CREATE_PURCHASE_PAYMENTS,
                'description' => 'បាទទូទាត់ប្រាក់អោយទៅ ' . $supplier->name_kh
            ];
            $journalEntries[] = [
                'code' => $journalCode,
                'branch_id' => $this->getBranch(),
                'currency_id' => $purchase->currency_id,
                'account_code' => $cash,
                'account_type_id' => $cashAccountType->account_type_id,
                'credit' => $request->payment_amount,
                'balance' => $request->payment_amount > 0 ? -abs($request->payment_amount) : 0,
                'journal_date' => Carbon::parse($request->payment_date)->format('Y-m-d'),
                'journal_type' => JournalTypeEnum::PURCHASE_PAYMENT,
                'reference' => $code,
                'supplier_id' => $request->supplier_id,
                'class_id' => $purchase->class_id,
                'create_form' => JournalCreateFormEnum::CREATE_PURCHASE_PAYMENTS,
                'description' => 'បាទទូទាត់ប្រាក់អោយទៅ ' . $supplier->name_kh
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
