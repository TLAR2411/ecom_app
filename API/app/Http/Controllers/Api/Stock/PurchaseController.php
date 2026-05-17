<?php

namespace App\Http\Controllers\Api\Stock;

use App\Enum\Journal\JournalCreateFormEnum;
use App\Enum\Journal\JournalTypeEnum;
use App\Enum\Purchase\PurchaseStatusEnum;
use App\Enum\Stock\StockTransactionEnum;
use App\Http\Controllers\Controller;
use App\Http\Requests\Purchase\StorePurchaseRequest;
use App\Http\Requests\Purchase\UpdatePurchaseRequest;
use App\Http\Resources\DataTableResource;
use App\Models\Branch;
use App\Models\ChartAccount;
use App\Models\Currency;
use App\Models\Journal;
use App\Models\JournalSetting;
use App\Models\ProductPrice;
use App\Models\Purchase;
use App\Models\PurchaseDetail;
use App\Models\PurchasePayment;
use App\Models\Stock;
use App\Models\StockSetting;
use App\Models\Supplier;
use App\Models\SupplierSetting;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class PurchaseController extends Controller
{
    public function list(Request $request)
    {
        try {
            $data = Purchase::query()
                ->with([
                    'currency',
                    'supplier'
                ])
                ->whereBranch($this->getBranch())
                ->filter($request->filter)
                ->orderByDesc('purchase_date')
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
            $data = PurchaseDetail::query()
                ->with([
                    'currency',
                    'product',
                    'unit'
                ])
                ->where('purchase_id', $request->purchase_id)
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

    public function show(Request $request)
    {
        try {

            $data = Purchase::query()
                ->with([
                    'purchaseDetails'
                ])
                ->findOrFail($request->id);

            $purchaseDetails = [];
            foreach ($data->purchaseDetails as $item) {
                $purchaseDetails[] = [
                    'id' => $item->id,
                    'product_id' => $item->product_id,
                    'unit_id' => $item->create_unit_id,
                    'purchase_price' => $item->create_unit_price,
                    'quantity' => $item->create_quantity,
                    'default_unit_id' => $item->unit_id,
                    'default_purchase_price' => $item->unit_price,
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
                    'supplier_id' => $data->supplier_id,
                    'grand_total_amount' => $data->grand_total_amount,
                    'sub_total_amount' => $data->sub_total_amount,
                    'purchase_date' => $data->purchase_date,
                    'purchase_type' => (float)$data->grand_total_amount == (float)$data->paid_amount ? "cash" : "bill",
                    'transactions' => $purchaseDetails,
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

            $data = Purchase::query()
                ->with([
                    'branch',
                    'currency',
                    'purchaseDetails.unit',
                    'purchaseDetails.product',
                    'supplier.supplierType',
                    'supplier.village.commune.district.province'
                ])
                ->findOrFail($request->id);

            $purchaseDetails = [];
            foreach ($data->purchaseDetails as $item) {
                $purchaseDetails[] = [
                    'id' => $item->id,
                    'product' => $item->product,
                    'unit_id' => $item->create_unit_id,
                    'unit' => $item->unit,
                    'purchase_price' => $item->create_unit_price,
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
                    'supplier' => $data->supplier,
                    'currency' => $data->currency,
                    'branch' => $data->branch,
                    'grand_total_amount' => $data->grand_total_amount,
                    'sub_total_amount' => $data->sub_total_amount,
                    'purchase_date' => $data->purchase_date,
                    'purchase_type' => (float)$data->grand_total_amount == (float)$data->paid_amount ? "cash" : "bill",
                    'transactions' => $purchaseDetails,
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

    public function store(StorePurchaseRequest $request)
    {
        DB::beginTransaction();
        try {
            $stockCode = $this->getBranchSymbol() . "-STOCK" . Carbon::now()->format("ymd") . strtoupper(substr(Str::uuid(), -4));
            $reference = $this->getBranchSymbol() . "-PUR" . Carbon::now()->format('ymdhis');
            $transactions = $request->transactions;

            $currency = Cache::remember('default_currency', 86400, function () {
                return Currency::where('default', true)->first()->id;
            });
            $branch = Branch::findOrFail($this->getBranch());

            $purchase = Purchase::create([
                'code' => $reference,
                'branch_id' => $this->getBranch(),
                'supplier_id' => $request->supplier_id,
                'purchase_date' => Carbon::parse($request->purchase_date)->format('Y-m-d'),
                'sub_total_amount' => $request->sub_total_amount ?? 0,
                'discount_amount' => $request->discount ?? 0,
                'tax_amount' => $request->tax_amount ?? 0,
                'grand_total_amount' => $request->grand_total_amount ?? 0,
                'paid_amount' => $request->purchase_type == 'cash' ? $request->grand_total_amount : 0,
                'status' => $request->purchase_type == 'cash' ? PurchaseStatusEnum::CLOSED : PurchaseStatusEnum::PENDING,
                'class_id' => $request->class_id ?? null
            ]);

            foreach ($transactions as $transaction) {
                if ($transaction['product_id'] != null && (float)$transaction['quantity'] > 0) {
                    $detail = PurchaseDetail::create([
                        'purchase_id' => $purchase->id,
                        'product_id' => $transaction['product_id'],

                        'create_unit_id' => $transaction['unit_id'],
                        'create_unit_price' => $transaction['purchase_price'],
                        'create_quantity' => $transaction['quantity'],

                        'unit_id' => $transaction['default_unit_id'],
                        'unit_price' => $transaction['default_purchase_price'],
                        'quantity' => $transaction['default_quantity'],

                        'sub_total_amount' => $transaction['sub_total_amount'] ?? 0,
                        'discount_amount' => $transaction['discount_amount'] ?? 0,
                        'tax_amount' => $transaction['tax_amount'] ?? 0,
                        'grand_total_amount' => $transaction['grand_total_amount'] ?? 0,
                        'reference' => $reference
                    ]);

                    ProductPrice::handleStock([
                        'code' => $stockCode,
                        'currency_id' => $currency,
                        'product_id' => $transaction['product_id'],
                        'supplier_id' => $request->supplier_id,
                        'branch_id' => $purchase->branch_id,
                        'stock_date' => Carbon::parse($request->purchase_date)->format('Y-m-d'),
                        'stock_in' => $transaction['default_quantity'],
                        'cost_price' => $transaction['grand_total_amount'],
                        'transaction' => StockTransactionEnum::PURCHASES,
                        'reference' => $reference,
                        'purchase_detail_id' => $detail->id
                    ]);

                    //                    Stock::create([
                    //                        'code' => $stockCode,
                    //                        'currency_id' => $currency,
                    //                        'product_id' => $transaction['product_id'],
                    //                        'supplier_id' => $request->supplier_id,
                    //                        'branch_id' => $purchase->branch_id,
                    //                        'stock_date' => Carbon::parse($request->purchase_date)->format('Y-m-d'),
                    //                        'stock_in' => $transaction['default_quantity'],
                    //                        'stock_balance' => $transaction['default_quantity'],
                    //                        'cost_in_price' => $transaction['grand_total_amount'],
                    //                        'transaction' => StockTransactionEnum::PURCHASES,
                    //                        'reference' => $reference,
                    //                        'purchase_detail_id' => $detail->id
                    //                    ]);
                    //
                    //                    $productPrice = ProductPrice::query()
                    //                        ->where('product_id', $transaction['product_id'])
                    //                        ->where('branch_id', $purchase->branch_id)
                    //                        ->first();
                    //
                    //                    $averagePrice = $this->getAveragePrice($transaction['product_id'], $purchase->branch_id) ?? 0;
                    //
                    //                    $productPrice->average_price = $averagePrice;
                    //                    $productPrice->quantity += (float)$transaction['default_quantity'];
                    //                    $productPrice->save();
                }
            }

            if ($request->purchase_type == 'cash') {
                $this->handlePayment($purchase, $branch);
            }
            $this->handleJournalEntry($request, $currency, $reference, Carbon::parse($request->purchase_date)->format('Y-m-d'), JournalCreateFormEnum::CREATE_PURCHASES, $branch);

            DB::commit();
            return response()->json([
                'status' => true,
                'message' => 'Successful Insert Purchase Request',
                'data' => [
                    'purchase_id' => $purchase->id
                ]
            ]);
        } catch (\Throwable $th) {
            DB::rollBack();
            return response()->json([
                'status' => false,
                'message' => $th->getMessage()
            ],500);
        }
    }

    public function update(UpdatePurchaseRequest $request)
    {
        // Start a database transaction. If any step fails, all changes will be rolled back.
        DB::beginTransaction();

        try {
            // 1. Find the purchase record or fail with a 404 error.
            $purchase = Purchase::findOrFail($request->id);
            $branchId = $purchase->branch_id; // Store branch_id for repeated use.
            $branch = Branch::findOrFail($branchId);

            // 2. REVERT: Undo the impact of the old purchase details on stock levels.
            $oldDetails = $purchase->purchaseDetails()->get();
            $oldPayments = $purchase->purchasePayments()->get();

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
                    $productPrice->quantity -= (float)$oldDetail->quantity;
                    $productPrice->save();
                    // Note: The average price will be fully recalculated later with new data.
                }

                // Delete the associated stock entry.
                Stock::where('purchase_detail_id', $oldDetail->id)->delete();
            }

            // Now, delete all old purchase details for this purchase in one go.
            $purchase->purchaseDetails()->delete();
            $purchase->purchasePayments()->delete();
            Journal::where('reference', $purchase->code)->delete();

            // 3. UPDATE: Modify the main purchase record with new data from the request.
            $purchase->update([
                'supplier_id' => $request->supplier_id,
                'purchase_date' => Carbon::parse($request->purchase_date)->format('Y-m-d'),
                'sub_total_amount' => $request->sub_total_amount ?? 0,
                'discount_amount' => $request->discount ?? 0,
                'tax_amount' => $request->tax_amount ?? 0,
                'grand_total_amount' => $request->grand_total_amount ?? 0,
                'paid_amount' => $request->purchase_type == 'cash' ? $request->grand_total_amount : 0,
                'status' => $request->purchase_type == 'cash' ? PurchaseStatusEnum::CLOSED : PurchaseStatusEnum::PENDING,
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
                $newDetail = PurchaseDetail::create([
                    'purchase_id' => $purchase->id,
                    'product_id' => $transaction['product_id'],
                    'create_unit_id' => $transaction['unit_id'],
                    'create_unit_price' => $transaction['purchase_price'],
                    'create_quantity' => $transaction['quantity'],
                    'unit_id' => $transaction['default_unit_id'],
                    'unit_price' => $transaction['default_purchase_price'],
                    'quantity' => $transaction['default_quantity'],
                    'sub_total_amount' => $transaction['sub_total_amount'] ?? 0,
                    'discount_amount' => $transaction['discount_amount'] ?? 0,
                    'tax_amount' => $transaction['tax_amount'] ?? 0,
                    'grand_total_amount' => $transaction['grand_total_amount'] ?? 0,
                    'reference' => $purchase->code,
                ]);

                // Generate a unique code for this specific stock entry.
                $stockCode = $this->getBranchSymbol() . "-STOCK" . Carbon::now()->format("ymd") . strtoupper(substr(Str::uuid(), -4));

                // Create the corresponding stock record, using the ID from the newly created PurchaseDetail.
                Stock::create([
                    'code' => $stockCode,
                    'currency_id' => $currency,
                    'product_id' => $transaction['product_id'],
                    'supplier_id' => $request->supplier_id,
                    'branch_id' => $branchId,
                    'stock_date' => Carbon::parse($request->purchase_date)->format('Y-m-d'),
                    'stock_in' => $transaction['default_quantity'],
                    'stock_balance' => $transaction['default_quantity'], // This is a new stock entry.
                    'cost_in_price' => $transaction['grand_total_amount'],
                    'transaction' => StockTransactionEnum::PURCHASES,
                    'reference' => $purchase->code,
                    'purchase_detail_id' => $newDetail->id, // FIX: Use the ID from the new detail.
                ]);

                // Update the product's overall price and quantity.
                $productPrice = ProductPrice::query()
                    ->where('product_id', $transaction['product_id'])
                    ->where('branch_id', $branchId)
                    ->firstOrFail(); // Use firstOrFail to ensure the product price record exists.

                // Add the new quantity to the product's total stock.
                $productPrice->quantity += (float)$transaction['default_quantity'];

                // Recalculate the average price for the product.
                $productPrice->average_price = $this->getAveragePrice($transaction['product_id'], $branchId) ?? 0;
                $productPrice->save();
            }

            if ($request->purchase_type == 'cash') {
                $this->handlePayment($purchase, $branch);
            }
            $this->handleJournalEntry($request, $currency, $purchase->code, Carbon::parse($request->purchase_date)->format('Y-m-d'), JournalCreateFormEnum::CREATE_PURCHASES, $branch);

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

    private function getAveragePrice($productId, $branchId)
    {
        $stock = Stock::query()
            ->select([
                DB::raw("NULLIF(SUM(cost_in_price),0) / NULLIF(SUM(stock_in), 0) AS average_price")
            ])
            ->where('product_id', $productId)
            ->where('branch_id', $branchId)
            ->groupBy('product_id', 'branch_id')
            ->first();

        return $stock->average_price;
    }

    private function handlePayment($purchase, $branch)
    {
        $code = $branch->symbol . "-PPAY" . Carbon::now()->format('ymdhis');
        PurchasePayment::create([
            'code' => $code,
            'branch_id' => $purchase->branch_id,
            'purchase_id' => $purchase->id,
            'supplier_id' => $purchase->supplier_id,
            'payment_date' => Carbon::parse($purchase->purchase_date)->format('Y-m-d'),
            'payment_amount' => $purchase->grand_total_amount,
            'status' => 1
        ]);
    }

    private function handleJournalEntry($request, $currency, $reference, $journalDate, $form, $branch)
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
        $bill = Cache::remember('accounts_payable', 86400, function () {
            return SupplierSetting::where('key', 'accounts_payable')->value('value');
        });
        $billAccountType = ChartAccount::where('code', $bill)->first();
        $supplier = Supplier::query()
            ->findOrFail($request->supplier_id);

        $description = $request->purchase_type == 'cash' ? 'ទិញចូលពី  ' . $supplier->name_kh . ' ទូទាត់សាច់ប្រាក់រួចរាល់' : 'ទិញចូលពី ' . $supplier->name_kh . ' មិនទាន់ទូទាត់សាច់ប្រាក់';

        $journalEntries[] = [
            'code' => $journalCode,
            'branch_id' => $branch->id,
            'currency_id' => $currency,
            'account_code' => $stock,
            'account_type_id' => $stockAccountType->account_type_id,
            'debit' => $request->grand_total_amount,
            'balance' => $request->grand_total_amount,
            'journal_date' => $journalDate,
            'journal_type' => JournalTypeEnum::PURCHASE,
            'reference' => $reference,
            'supplier_id' => $request->supplier_id,
            'class_id' => $request->class_id ?? null,
            'create_form' => $form,
            'description' => $description
        ];
        $journalEntries[] = [
            'code' => $journalCode,
            'branch_id' => $branch->id,
            'currency_id' => $currency,
            'account_code' => $request->purchase_type == 'cash' ? $cash : $bill,
            'account_type_id' => $request->purchase_type == 'cash' ? $cashAccountType->account_type_id : $billAccountType->account_type_id,
            'credit' => $request->grand_total_amount,
            'balance' => $request->grand_total_amount > 0 ? -abs($request->grand_total_amount) : 0,
            'journal_date' => $journalDate,
            'journal_type' => JournalTypeEnum::PURCHASE,
            'reference' => $reference,
            'supplier_id' => $request->supplier_id,
            'class_id' => $request->class_id ?? null,
            'create_form' => $form,
            'description' => $description
        ];

        foreach ($journalEntries as $item) {
            Journal::create($item);
        }
    }

    public function delete(Request $request)
    {
        DB::beginTransaction();
        try {

            $purchase = Purchase::findOrFail($request->id);

            $stocks = Stock::where('reference', $purchase->code)->get();
            foreach ($stocks as $stock) {
                $lastStock = Stock::query()
                    ->where('product_id', $stock->product_id)
                    ->where('branch_id', $stock->branch_id)
                    ->where('id', '!=', $stock->id)
                    ->get();
                $totalStockIn = $lastStock->sum('stock_in');
                $averagePrice = $totalStockIn > 0 ? $lastStock->sum('cost_in_price') / $totalStockIn : 0;

                $productPriceQuery = ProductPrice::query()
                    ->where('product_id', $stock->product_id)
                    ->where('branch_id', $stock->branch_id);

                if ($stock->stock_in > 0) {
                    $productPriceQuery->decrement('quantity', $stock->stock_in);
                } else {
                    $productPriceQuery->increment('quantity', $stock->stock_out);
                }

                $productPriceQuery->update([
                    'average_price' => $averagePrice,
                ]);

                $stock->delete();
            }

            $payments = PurchasePayment::where('purchase_id', $request->id)->get();

            foreach ($payments as $item) {
                Journal::where('reference', $item->code)->delete();
                $item->delete();
            }

            PurchaseDetail::where('purchase_id', $request->id)->delete();
            Journal::where('reference', $purchase->code)->delete();
            $purchase->delete();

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
            $data = Purchase::where('code', $request->code)->first();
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
