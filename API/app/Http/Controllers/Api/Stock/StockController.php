<?php

namespace App\Http\Controllers\Api\Stock;

use App\Enum\Journal\JournalTypeEnum;
use App\Enum\Stock\StockTransactionEnum;
use App\Http\Controllers\Controller;
use App\Http\Resources\DataTableResource;
use App\Models\Branch;
use App\Models\ChartAccount;
use App\Models\Currency;
use App\Models\Journal;
use App\Models\LoanSetting;
use App\Models\ProductPrice;
use App\Models\Stock;
use App\Models\StockSetting;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Reverb\Loggers\Log;

class StockController extends Controller
{
    public function list(Request $request)
    {
        try {
            $data = Stock::query()
                ->filter($request->filter)
                ->with([
                    'customer',
                    'supplier',
                    'person',
                    'createdBy',
                    'currency',
                    'product'
                ])
                ->whereBranch($this->getBranch())
                ->orderByDesc('stock_date')
                ->orderByDesc('id')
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

    public function adjustment(Request $request)
    {
        DB::beginTransaction();
        try {

            $stockCode = $this->getBranchSymbol() . "-STOCK" . Carbon::now()->format("ymd") . strtoupper(substr(Str::uuid(), -4));
            $journalCode = $this->getBranchSymbol() . "-JNL" . Carbon::now()->format("ymd") . strtoupper(substr(Str::uuid(), -4));
            $reference = $this->getBranchSymbol() . "-STOCK-" . Carbon::now()->format('ymdhis');

            $currency = Currency::where('default', true)->first()->id;
            $journalEntries = [];

            $stock = Cache::remember('account_for_inventory', 86400, function () {
                return StockSetting::where('key', 'account_for_inventory')->value('value');
            });
            $adjustmentLost = Cache::remember('account_for_adjustment_lost', 86400, function () {
                return StockSetting::where('key', 'account_for_adjustment_lost')->value('value');
            });
            $adjustmentOver = Cache::remember('account_for_adjustment_over', 86400, function () {
                return StockSetting::where('key', 'account_for_adjustment_over')->value('value');
            });

            $suspended = Cache::remember('account_for_suspended', 86400, function () {
                return StockSetting::where('key', 'account_for_suspended')->value('value');
            });


            // Loop Insert Stock
            foreach ($request->transactions as $value) {
                if (isset($value['product_price_id'])) {
                    $productPrice = ProductPrice::findOrFail($value['product_price_id']);
                    $balanceStock = $value['stock_in'] > 0 ? $value['stock_in'] : -abs($value['stock_out']);
                    $costInPrice = $value['stock_in'] > 0 ? $value['cost_price'] : 0;
                    $costOutPrice = $value['stock_out'] > 0 ? $value['cost_price'] : 0;

                    Stock::create([
                        'code' => $stockCode,
                        'currency_id' => $currency,
                        'product_id' => $productPrice->product_id,
                        'branch_id' => $productPrice->branch_id,
                        'stock_date' => Carbon::parse($request->stock_date)->format('Y-m-d'),
                        'stock_in' => $value['stock_in'],
                        'stock_out' => $value['stock_out'],
                        'stock_balance' => $balanceStock,
                        'cost_in_price' => $costInPrice,
                        'cost_out_price' => $costOutPrice,
                        'transaction' => StockTransactionEnum::ADJUSTMENT,
                        'reference' => $reference,
                        'person_id' => $request->person_id ?? null
                    ]);

                    if ($costInPrice > 0) {
                        $averagePrice = Stock::query()
                            ->select([
                                DB::raw("NULLIF(SUM(cost_in_price),0) / NULLIF(SUM(stock_in), 0) AS average_price")
                            ])
                            ->where('branch_id', $productPrice->branch_id)
                            ->where('product_id', $productPrice->product_id)
                            ->groupBy('branch_id', 'product_id')
                            ->first();


                        $productPrice->average_price = $averagePrice->average_price;
                        $productPrice->quantity += (float)$value['stock_in'];
                        $productPrice->save();
                    } else {
                        $productPrice->quantity -= (float)$value['stock_out'];
                        $productPrice->save();
                    }
                }
            }

            // Journal Entry
            $stockAccountType = ChartAccount::where('code', $stock)->first();
            $adjustmentOverAccountType = ChartAccount::where('code', $adjustmentOver)->first();
            $adjustmentLostAccountType = ChartAccount::where('code', ($request->person_id != null ? $suspended : $adjustmentLost))->first();

            if ($request->totalCostInPrice) {
                $journalEntries[] = [
                    'code' => $journalCode,
                    'branch_id' => $this->getBranch(),
                    'currency_id' => $currency,
                    'account_code' => $stock,
                    'account_type_id' => $stockAccountType->account_type_id,
                    'debit' => $request->totalCostInPrice,
                    'balance' => $request->totalCostInPrice,
                    'journal_date' => Carbon::parse($request->stock_date)->format('Y-m-d'),
                    'journal_type' => JournalTypeEnum::ADJUSTMENT,
                    'reference' => $reference,
                    'description' => $request->description ?? null
                ];
                $journalEntries[] = [
                    'code' => $journalCode,
                    'branch_id' => $this->getBranch(),
                    'currency_id' => $currency,
                    'account_code' => $adjustmentOver,
                    'account_type_id' => $adjustmentOverAccountType->account_type_id,
                    'credit' => $request->totalCostInPrice,
                    'balance' => $request->totalCostInPrice > 0 ? -abs($request->totalCostInPrice) : 0,
                    'journal_date' => Carbon::parse($request->stock_date)->format('Y-m-d'),
                    'journal_type' => JournalTypeEnum::ADJUSTMENT,
                    'reference' => $reference,
                    'description' => $request->description ?? null
                ];
            }

            if ($request->totalCostOutPrice) {
                $journalEntries[] = [
                    'code' => $journalCode,
                    'branch_id' => $this->getBranch(),
                    'currency_id' => $currency,
                    'account_code' => $adjustmentLost,
                    'account_type_id' => $adjustmentLostAccountType->account_type_id,
                    'debit' => $request->totalCostOutPrice,
                    'balance' => $request->totalCostOutPrice,
                    'journal_date' => Carbon::parse($request->stock_date)->format('Y-m-d'),
                    'journal_type' => JournalTypeEnum::ADJUSTMENT,
                    'reference' => $reference,
                    'description' => $request->description ?? null
                ];
                $journalEntries[] = [
                    'code' => $journalCode,
                    'branch_id' => $this->getBranch(),
                    'currency_id' => $currency,
                    'account_code' => $stock,
                    'account_type_id' => $stockAccountType->account_type_id,
                    'credit' => $request->totalCostOutPrice,
                    'balance' => $request->totalCostOutPrice > 0 ? -abs($request->totalCostOutPrice) : 0,
                    'journal_date' => Carbon::parse($request->stock_date)->format('Y-m-d'),
                    'journal_type' => JournalTypeEnum::ADJUSTMENT,
                    'reference' => $reference,
                    'description' => $request->description ?? null
                ];
            }

            foreach ($journalEntries as $entry) {
                Journal::create($entry);
            }

            DB::commit();
            return response()->json([
                'status' => true,
                'message' => 'Successful operation'
            ]);
        } catch (\Throwable $th) {
            DB::rollback();
            return response()->json([
                'status' => false,
                'message' => $th->getMessage()
            ]);
        }
    }
}
