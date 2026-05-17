<?php

namespace App\Http\Controllers\Api\Stock;

use App\Enum\Journal\JournalCreateFormEnum;
use App\Enum\Journal\JournalTypeEnum;
use App\Enum\Sale\SaleStatusEnum;
use App\Enum\Stock\StockTransactionEnum;
use App\Http\Controllers\Controller;
use App\Http\Requests\Purchase\UpdatePurchaseRequest;
use App\Http\Requests\Sale\StoreSaleRequest;
use App\Http\Resources\DataTableResource;
use App\Models\Branch;
use App\Models\ChartAccount;
use App\Models\Currency;
use App\Models\Customer;
use App\Models\CustomerSetting;
use App\Models\Journal;
use App\Models\JournalSetting;
use App\Models\ProductPrice;
use App\Models\ProductSetting;
use App\Models\Sale;
use App\Models\SaleDetail;
use App\Models\SalePayment;
use App\Models\Stock;
use App\Models\StockSetting;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class SaleController extends Controller
{
    public function show(Request $request)
    {
        try {

            $data = Sale::query()
                ->with([
                    'saleDetails'
                ])
                ->findOrFail($request->id);

            $saleDetails = [];
            foreach ($data->saleDetails as $item) {
                $saleDetails[] = [
                    'id' => $item->id,
                    'product_id' => $item->product_id,
                    'unit_id' => $item->create_unit_id,
                    'sale_price' => $item->create_unit_price,
                    'quantity' => $item->create_quantity,
                    'default_unit_id' => $item->unit_id,
                    'default_sale_price' => $item->unit_price,
                    'default_quantity' => $item->quantity,
                    'isPriceEdited' => false,
                    'grand_total_amount' => $item->grand_total_amount,
                    'sub_total_amount' => $item->sub_total_amount,
                ];
            }

            return response()->json([
                'status' => true,
                'data' => [
                    'id' => $data->id,
                    'customer_id' => $data->customer_id,
                    'grand_total_amount' => $data->grand_total_amount,
                    'sub_total_amount' => $data->sub_total_amount,
                    'sale_date' => $data->sale_date,
                    'sale_type' => (float)$data->grand_total_amount == (float)$data->paid_amount ? "cash" : "bill",
                    'transactions' => $saleDetails,
                    'class_id' => $data->class_id,

                ]
            ]);
        } catch (\Throwable $th) {
            return response()->json([
                'status' => false,
                'message' => $th->getMessage()
            ]);
        }
    }

    public function showInvoice(Request $request)
    {
        try {

            $data = Sale::query()
                ->with([
                    'branch',
                    'currency',
                    'saleDetails.unit',
                    'saleDetails.product',
                    'customer.customerType',
                    'customer.village.commune.district.province'
                ])
                ->findOrFail($request->id);

            $saleDetails = [];
            foreach ($data->saleDetails as $item) {
                $saleDetails[] = [
                    'id' => $item->id,
                    'product' => $item->product,
                    'unit_id' => $item->create_unit_id,
                    'unit' => $item->unit,
                    'sale_price' => $item->create_unit_price,
                    'quantity' => $item->create_quantity,
                    'default_unit_id' => $item->unit_id,
                    'default_sale_price' => $item->unit_price,
                    'default_quantity' => $item->quantity,
                    'isPriceEdited' => false,
                    'grand_total_amount' => $item->grand_total_amount,
                    'sub_total_amount' => $item->sub_total_amount,
                ];
            }

            return response()->json([
                'status' => true,
                'data' => [
                    'id' => $data->id,
                    'code' => $data->code,
                    'customer' => $data->customer,
                    'currency' => $data->currency,
                    'branch' => $data->branch,
                    'grand_total_amount' => $data->grand_total_amount,
                    'sub_total_amount' => $data->sub_total_amount,
                    'sale_date' => $data->sale_date,
                    'sale_type' => (float)$data->grand_total_amount == (float)$data->paid_amount ? "cash" : "bill",
                    'transactions' => $saleDetails,
                    'class_id' => $data->class_id,
                ]
            ]);
        } catch (\Throwable $th) {
            return response()->json([
                'status' => false,
                'message' => $th->getMessage()
            ]);
        }
    }

    public function list(Request $request)
    {
        try {
            $data = Sale::query()
                ->with([
                    'currency',
                    'customer'
                ])
                ->whereBranch($this->getBranch())
                ->filter($request->filter)
                ->orderByDesc('sale_date')
                ->paginate($request->limit);

            $data = DataTableResource::collection($data)->response()->getData(true);

            return response()->json([
                'status' => true,
                'data' => $data
            ]);
        } catch (\Throwable $th) {
            return response()->json([
                'status' => false,
                'message' => $th->getMessage()
            ]);
        }
    }

    public function listDetail(Request $request)
    {
        try {
            $data = SaleDetail::query()
                ->with([
                    'currency',
                    'product',
                    'unit'
                ])
                ->where('sale_id', $request->sale_id)
                ->paginate($request->limit);

            $data = DataTableResource::collection($data)->response()->getData(true);

            return response()->json([
                'status' => true,
                'data' => $data
            ]);
        } catch (\Throwable $th) {
            return response()->json([
                'status' => false,
                'message' => $th->getMessage()
            ]);
        }
    }

    public function store(StoreSaleRequest $request)
    {
        DB::beginTransaction();
        try {
            $stockCode = $this->getBranchSymbol() . "-STOCK" . Carbon::now()->format("ymd") . strtoupper(substr(Str::uuid(), -4));
            $reference = $this->getBranchSymbol() . "-SALE" . Carbon::now()->format('ymdhis');
            $transactions = $request->transactions;

            $currency = Cache::remember('default_currency', 86400, function () {
                return Currency::where('default', true)->first()->id;
            });
            $branch = Branch::findOrFail($this->getBranch());

            $costOfGoodSale = 0;

            $sale = Sale::create([
                'code' => $reference,
                'branch_id' => $this->getBranch(),
                'customer_id' => $request->customer_id,
                'sale_date' => Carbon::parse($request->sale_date)->format('Y-m-d'),
                'sub_total_amount' => $request->sub_total_amount ?? 0,
                'discount_amount' => $request->discount ?? 0,
                'tax_amount' => $request->tax_amount ?? 0,
                'grand_total_amount' => $request->grand_total_amount ?? 0,
                'paid_amount' => $request->sale_type == 'cash' ? $request->grand_total_amount : 0,
                'status' => $request->sale_type == 'cash' ? SaleStatusEnum::CLOSED : SaleStatusEnum::PENDING,
                'class_id' => $request->class_id ?? null
            ]);

            foreach ($transactions as $transaction) {
                if ($transaction['product_id'] != null && (float)$transaction['quantity'] > 0) {
                    $detail = SaleDetail::create([
                        'sale_id' => $sale->id,
                        'product_id' => $transaction['product_id'],

                        'create_unit_id' => $transaction['unit_id'],
                        'create_unit_price' => $transaction['sale_price'],
                        'create_quantity' => $transaction['quantity'],

                        'unit_id' => $transaction['default_unit_id'],
                        'unit_price' => $transaction['default_sale_price'],
                        'quantity' => $transaction['default_quantity'],

                        'sub_total_amount' => $transaction['sub_total_amount'] ?? 0,
                        'discount_amount' => $transaction['discount_amount'] ?? 0,
                        'tax_amount' => $transaction['tax_amount'] ?? 0,
                        'grand_total_amount' => $transaction['grand_total_amount'] ?? 0,
                        'reference' => $reference
                    ]);
                    $productPrice = ProductPrice::query()
                        ->where('product_id', $transaction['product_id'])
                        ->where('branch_id', $sale->branch_id)
                        ->first();

                    $costOfGoodSale += (float)$productPrice->average_price * $transaction['default_quantity'];

                    $productPrice->quantity -= (float)$transaction['default_quantity'];
                    $productPrice->save();

                    Stock::create([
                        'code' => $stockCode,
                        'currency_id' => $currency,
                        'product_id' => $transaction['product_id'],
                        'customer_id' => $request->customer_id,
                        'branch_id' => $sale->branch_id,
                        'stock_date' => Carbon::parse($request->sale_date)->format('Y-m-d'),
                        'stock_out' => $transaction['default_quantity'],
                        'stock_balance' => $transaction['default_quantity'] > 0 ? -abs($transaction['default_quantity']) : 0,
                        'cost_out_price' => $costOfGoodSale,
                        'transaction' => StockTransactionEnum::SALES,
                        'reference' => $reference,
                        'sale_detail_id' => $detail->id
                    ]);
                }
            }

            if ($request->sale_type == 'cash') {
                $this->handlePayment($sale, $branch);
            }
            $this->handleJournalEntry($request, $currency, $reference, Carbon::parse($request->sale_date)->format('Y-m-d'), JournalCreateFormEnum::CREATE_SALES, $branch, $costOfGoodSale);

            DB::commit();
            return response()->json([
                'status' => true,
                'message' => 'Successful Insert Sale Request',
                'data' => [
                    'sale_id' => $sale->id
                ]
            ]);
        } catch (\Throwable $th) {
            DB::rollBack();
            return response()->json([
                'status' => false,
                'message' => $th->getMessage()
            ]);
        }
    }

    public function update(UpdatePurchaseRequest $request)
    {
        // Start a database transaction. If any step fails, all changes will be rolled back.
        DB::beginTransaction();

        try {
            // 1. Find the purchase record or fail with a 404 error.
            $sale = Sale::findOrFail($request->id);
            $branchId = $sale->branch_id; // Store branch_id for repeated use.
            $branch = Branch::findOrFail($branchId);

            // 2. REVERT: Undo the impact of the old purchase details on stock levels.
            $oldDetails = $sale->saleDetails()->get();
            $oldPayments = $sale->salePayments()->get();

            $costOfGoodSale = 0;

            foreach ($oldPayments as $oldPayment) {
                Journal::where('reference', $oldPayment->code)->delete();
            }

            foreach ($oldDetails as $oldDetail) {
                $productPrice = ProductPrice::query()
                    ->where('product_id', $oldDetail->product_id)
                    ->where('branch_id', $branchId)
                    ->first();

                if ($productPrice) {
                    // Subtract the old quantity from the product's total quantity.
                    $productPrice->quantity += (float)$oldDetail->quantity;
                    $productPrice->save();
                    // Note: The average price will be fully recalculated later with new data.
                }

                // Delete the associated stock entry.
                Stock::where('sale_detail_id', $oldDetail->id)->delete();
            }

            // Now, delete all old purchase details for this purchase in one go.
            $sale->saleDetails()->delete();
            $sale->salePayments()->delete();
            Journal::where('reference', $sale->code)->delete();

            // 3. UPDATE: Modify the main purchase record with new data from the request.
            $sale->update([
                'customer_id' => $request->customer_id,
                'sale_date' => Carbon::parse($request->sale_date)->format('Y-m-d'),
                'sub_total_amount' => $request->sub_total_amount ?? 0,
                'discount_amount' => $request->discount ?? 0,
                'tax_amount' => $request->tax_amount ?? 0,
                'grand_total_amount' => $request->grand_total_amount ?? 0,
                'paid_amount' => $request->sale_type == 'cash' ? $request->grand_total_amount : 0,
                'status' => $request->sale_type == 'cash' ? SaleStatusEnum::CLOSED : SaleStatusEnum::PENDING,
                'class_id' => $request->class_id ?? null,
            ]);

            //
            $currency = Cache::remember('default_currency', 86400, function () {
                return Currency::where('default', true)->first()->id;
            });

            // 4. RE-APPLY: Create new purchase details and stock entries from the request data.
            foreach ($request->transactions as $transaction) {
                // Ensure the transaction has a product and a valid quantity before processing.
                if (empty($transaction['product_id']) || (float)$transaction['quantity'] <= 0) {
                    continue; // Skip invalid or empty transaction rows.
                }

                // Create the new PurchaseDetail record.
                $newDetail = SaleDetail::create([
                    'sale_id' => $sale->id,
                    'product_id' => $transaction['product_id'],
                    'create_unit_id' => $transaction['unit_id'],
                    'create_unit_price' => $transaction['sale_price'],
                    'create_quantity' => $transaction['quantity'],
                    'unit_id' => $transaction['default_unit_id'],
                    'unit_price' => $transaction['default_sale_price'],
                    'quantity' => $transaction['default_quantity'],
                    'sub_total_amount' => $transaction['sub_total_amount'] ?? 0,
                    'discount_amount' => $transaction['discount_amount'] ?? 0,
                    'tax_amount' => $transaction['tax_amount'] ?? 0,
                    'grand_total_amount' => $transaction['grand_total_amount'] ?? 0,
                    'reference' => $sale->code,
                ]);

                // Generate a unique code for this specific stock entry.
                $stockCode = $this->getBranchSymbol() . "-STOCK" . Carbon::now()->format("ymd") . strtoupper(substr(Str::uuid(), -4));

                $productPrice = ProductPrice::query()
                    ->where('product_id', $transaction['product_id'])
                    ->where('branch_id', $branchId)
                    ->firstOrFail(); // Use firstOrFail to ensure the product price record exists.

                // Add the new quantity to the product's total stock.
                $productPrice->quantity -= (float)$transaction['default_quantity'];
                $costOfGoodSale += (float)$productPrice->average_price * $transaction['default_quantity'];

                $productPrice->save();

                // Create the corresponding stock record, using the ID from the newly created PurchaseDetail.
                Stock::create([
                    'code' => $stockCode,
                    'currency_id' => $currency,
                    'product_id' => $transaction['product_id'],
                    'customer_id' => $request->customer_id,
                    'branch_id' => $branchId,
                    'stock_date' => Carbon::parse($request->sale_date)->format('Y-m-d'),
                    'stock_out' => $transaction['default_quantity'],
                    'stock_balance' => $transaction['default_quantity'] > 0 ? -abs($transaction['default_quantity']) : 0, // This is a new stock entry.
                    'cost_out_price' => $costOfGoodSale,
                    'transaction' => StockTransactionEnum::SALES,
                    'reference' => $sale->code,
                    'sale_detail_id' => $newDetail->id, // FIX: Use the ID from the new detail.
                ]);

                // Update the product's overall price and quantity.


            }

            if ($request->sale_type == 'cash') {
                $this->handlePayment($sale, $branch);
            }
            $this->handleJournalEntry($request, $currency, $sale->code, Carbon::parse($request->sale_date)->format('Y-m-d'), JournalCreateFormEnum::CREATE_SALES, $branch, $costOfGoodSale);

            DB::commit();
            return response()->json([
                'status' => true,
                'message' => 'Purchase updated successfully.',
            ]);
        } catch (Throwable $th) {
            DB::rollBack();
            return response()->json([
                'status' => false,
                'message' => 'An error occurred: ' . $th->getMessage(),
            ]);
        }
    }

    private function handlePayment($sale, $branch)
    {
        $code = $branch->symbol . "-SPAY" . Carbon::now()->format('ymdhis');
        SalePayment::create([
            'code' => $code,
            'branch_id' => $sale->branch_id,
            'sale_id' => $sale->id,
            'customer_id' => $sale->customer_id,
            'payment_date' => Carbon::parse($sale->sale_date)->format('Y-m-d'),
            'payment_amount' => $sale->grand_total_amount,
            'status' => 1
        ]);
    }

    private function handleJournalEntry($request, $currency, $reference, $journalDate, $form, $branch, $costOfGoodSoldAmount)
    {
        $journalCode = $branch->symbol . "-JNL" . Carbon::now()->format("ymd") . strtoupper(substr(Str::uuid(), -4));
        $journalEntries = [];

        $stock = Cache::remember('account_for_inventory', 86400, function () {
            return StockSetting::where('key', 'account_for_inventory')->value('value');
        });
        $stockAccountType = ChartAccount::where('code', $stock)->first();

        $cash = Cache::remember('cash_on_hand', 86400, function () {
            return JournalSetting::where('key', 'cash_on_hand')->value('value');
        });
        $cashAccountType = ChartAccount::where('code', $cash)->first();

        $bill = Cache::remember('accounts_receivable', 86400, function () {
            return CustomerSetting::where('key', 'accounts_receivable')->value('value');
        });
        $billAccountType = ChartAccount::where('code', $bill)->first();

        $income = Cache::remember('accounts_for_sale_income', 86400, function () {
            return ProductSetting::where('key', 'accounts_for_sale_income')->value('value');
        });
        $incomeAccountType = ChartAccount::where('code', $income)->first();
        $costOfGoodSold = Cache::remember('account_for_cost_of_good_sold', 86400, function () {
            return ProductSetting::where('key', 'account_for_cost_of_good_sold')->value('value');
        });
        $costOfGoodSoldAccountType = ChartAccount::where('code', $costOfGoodSold)->first();

        $customer = Customer::query()
            ->findOrFail($request->customer_id);

        $incomeAmount = (float)$request->grand_total_amount;

        $description = $request->sale_type == 'cash' ? 'ថ្លៃដើមបានលក់ទៅអោយ ' . $customer->name_kh . ' ទូទាត់សាច់ប្រាក់រួចរាល់' : 'លក់ទៅអោយ ' . $customer->name_kh . ' មិនទាន់ទូទាត់សាច់ប្រាក់';

        $journalEntries[] = [
            'code' => $journalCode,
            'branch_id' => $branch->id,
            'currency_id' => $currency,
            'account_code' => $stock,
            'account_type_id' => $stockAccountType->account_type_id,
            'credit' => round($costOfGoodSoldAmount),
            'balance' => round($costOfGoodSoldAmount) > 0 ? -abs(round($costOfGoodSoldAmount)) : 0,
            'journal_date' => $journalDate,
            'journal_type' => JournalTypeEnum::SALE,
            'reference' => $reference,
            'customer_id' => $request->customer_id,
            'class_id' => $request->class_id ?? null,
            'create_form' => $form,
            'description' => $description
        ];
        $journalEntries[] = [
            'code' => $journalCode,
            'branch_id' => $branch->id,
            'currency_id' => $currency,
            'account_code' => $costOfGoodSold,
            'account_type_id' => $costOfGoodSoldAccountType->account_type_id,
            'debit' => round($costOfGoodSoldAmount),
            'balance' => round($costOfGoodSoldAmount),
            'journal_date' => $journalDate,
            'journal_type' => JournalTypeEnum::SALE,
            'reference' => $reference,
            'customer_id' => $request->customer_id,
            'class_id' => $request->class_id ?? null,
            'create_form' => $form,
            'description' => $description
        ];
        $journalEntries[] = [
            'code' => $journalCode,
            'branch_id' => $branch->id,
            'currency_id' => $currency,
            'account_code' => $income,
            'account_type_id' => $incomeAccountType->account_type_id,
            'credit' => round($incomeAmount),
            'balance' => round($incomeAmount) > 0 ? -abs(round($incomeAmount)) : 0,
            'journal_date' => $journalDate,
            'journal_type' => JournalTypeEnum::SALE,
            'reference' => $reference,
            'customer_id' => $request->customer_id,
            'class_id' => $request->class_id ?? null,
            'create_form' => $form,
            'description' => 'ប្រាក់ចំណូលពីការលក់ទៅអោយ ' . $customer->name_kh
        ];
        $journalEntries[] = [
            'code' => $journalCode,
            'branch_id' => $branch->id,
            'currency_id' => $currency,
            'account_code' => $request->sale_type == 'cash' ? $cash : $bill,
            'account_type_id' => $request->sale_type == 'cash' ? $cashAccountType->account_type_id : $billAccountType->account_type_id,
            'debit' => round($incomeAmount),
            'balance' => round($incomeAmount),
            'journal_date' => $journalDate,
            'journal_type' => JournalTypeEnum::SALE,
            'reference' => $reference,
            'customer_id' => $request->customer_id,
            'class_id' => $request->class_id ?? null,
            'create_form' => $form,
            'description' => 'ប្រាក់ចំណូលពីការលក់ទៅអោយ ' . $customer->name_kh
        ];

        foreach ($journalEntries as $item) {
            Journal::create($item);
        }
    }

    public function delete(Request $request)
    {
        DB::beginTransaction();
        try {

            $sale = Sale::findOrFail($request->id);

            $stocks = Stock::where('reference', $sale->code)->get();
            foreach ($stocks as $stock) {

                $productPriceQuery = ProductPrice::query()
                    ->where('product_id', $stock->product_id)
                    ->where('branch_id', $stock->branch_id);

                if ($stock->stock_in > 0) {
                    $productPriceQuery->decrement('quantity', $stock->stock_in);
                } else {
                    $productPriceQuery->increment('quantity', $stock->stock_out);
                }

                $stock->delete();
            }

            $payments = SalePayment::where('sale_id', $request->id)->get();

            foreach ($payments as $item) {
                Journal::where('reference', $item->code)->delete();
                $item->delete();
            }

            SaleDetail::where('sale_id', $request->id)->delete();
            Journal::where('reference', $sale->code)->delete();
            $sale->delete();

            DB::commit();
            return response()->json([
                'status' => true,
                'message' => 'Successful Delete Purchase',
            ]);
        } catch (\Throwable $th) {
            DB::rollBack();
            return response()->json([
                'status' => false,
                'message' => $th->getMessage(),
            ]);
        }
    }

    public function showByCode(Request $request)
    {
        try {
            $data = Sale::where('code', $request->code)->first();
            return response()->json([
                'status' => true,
                'data' => $data,
            ]);
        } catch (\Throwable $th) {

            return response()->json([
                'status' => false,
                'message' => $th->getMessage(),
            ]);
        }
    }
}
