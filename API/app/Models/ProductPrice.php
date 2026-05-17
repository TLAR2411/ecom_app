<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class ProductPrice extends Model
{
    protected $fillable = [
        'branch_id',
        'product_id',
        'unit_id',
        'purchase_price',
        'sale_price',
        'discount',
        'tax',
        'average_price',
        'quantity',
        'quantity_alert',
        'effective_date',
        'closed_date'
    ];
    protected $casts = [
        'quantity' => 'float',
        'quantity_alert' => 'float',
        'purchase_price' => 'float',
        'sale_price' => 'float',
        'average_price' => 'float',
    ];

    public static function handleStock(array $data): self
    {
        return DB::transaction(function () use ($data) {
            // 1. Find or create the master product price record (Simplified Logic).
            if (isset($data['product_price_id'])) {
                $productPrice = self::findOrFail($data['product_price_id']);
            } else {
                $productPrice = self::query()
                    ->where('product_id', $data['product_id'])
                    ->where('branch_id', $data['branch_id'])
                    ->first();
            }

            // 2. Lock the record for update to prevent race conditions.
            $productPrice->refresh()->lockForUpdate();

            $stockInQty = (float)($data['stock_in'] ?? 0);
            $stockOutQty = (float)($data['stock_out'] ?? 0);
            $costPrice = (float)($data['cost_price'] ?? 0);
            $stockChange = $stockInQty - $stockOutQty;

            // 3. CRITICAL: Validate stock availability.
            if ($stockChange < 0 && $productPrice->quantity < abs($stockChange)) {
                throw new InsufficientStockException(
                    "Not enough stock for Product ID: {$productPrice->product_id}. Available: {$productPrice->quantity}, Required: " . abs($stockChange)
                );
            }


            // 4. Create the immutable stock ledger entry (BUG FIX #2).
            Stock::create([
                'product_id' => $productPrice->product_id,
                'branch_id' => $productPrice->branch_id,
                'stock_in' => $stockInQty,
                'stock_out' => $stockOutQty,
                'stock_balance' => $stockChange, // ✅ CORRECT: This is the new total quantity.
                'cost_in_price' => $stockInQty > 0 ? $costPrice : 0,
                'cost_out_price' => $stockOutQty > 0 ? $productPrice->average_price * $stockOutQty : 0,

                // Pass these directly from the data array
                'code' => $data['code'],
                'currency_id' => $data['currency_id'] ?? 1,
                'stock_date' => $data['stock_date'],
                'transaction' => $data['transaction'],
                'reference' => $data['reference'] ?? null,
                'supplier_id' => $data['supplier_id'] ?? null,
                'customer_id' => $data['customer_id'] ?? null,
                'purchase_detail_id' => $data['purchase_detail_id'] ?? null,
                'sale_detail_id' => $data['sale_detail_id'] ?? null,
                'person_id' => $data['person_id'] ?? null,
            ]);

            // 5. Update average price ONLY on "stock in".
            if ($stockInQty > 0 && $costPrice > 0) {
                $currentStock = Stock::query()
                    ->where('product_id', $productPrice->product_id)
                    ->where('branch_id', $productPrice->branch_id)
                    ->get();
                $currentTotalValue = $currentStock->sum('cost_in_price');
                $newTotalQuantity = $currentStock->sum('stock_in');

                $productPrice->average_price = ($currentTotalValue) / $newTotalQuantity;
            }

            // 6. Update the master quantity and save (BUG FIX #1).
            // This is now a single, correct operation.
            $productPrice->quantity += $stockChange;
            $productPrice->save();

            return $productPrice;
        }, 5); // Retry 5 times on deadlock
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}
