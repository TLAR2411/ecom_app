<?php

namespace App\Http\Controllers\Api\Stock;

use App\Helpers\KhmerDateHelper;
use App\Http\Controllers\Controller;
use App\Http\Resources\DataTableResource;
use App\Models\Branch;
use App\Models\Currency;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Supplier;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class StockReportController extends Controller
{
    public function productQuantitySummary(Request $request)
    {
        try {

            $validated = $request->validate([
                'filter.start_date' => 'nullable|date',
                'filter.end_date' => 'nullable|date',
                'branch_id' => 'required',
            ]);
            // --- 2. Setup Variables ---
            $startDate = !empty($validated['filter']['start_date'])
                ? Carbon::parse($validated['filter']['start_date'])->startOfDay()
                : null;

            $endDate = !empty($validated['filter']['end_date'])
                ? Carbon::parse($validated['filter']['end_date'])->endOfDay()
                : null;

            $branchId = $validated['branch_id'];

            // Determine branch name
            $branchName = ($branchId == "*")
                ? "គ្រប់សាខា"
                : Branch::find($branchId)->name_kh ?? 'N/A';

            // Build the query using Eloquent and Query Builder
            $productsQuery = Product::query()
                ->select('products.*')
                ->addSelect([
                    'stock_in' => DB::table('stocks')
                        ->whereColumn('stocks.product_id', 'products.id')
                        ->whereNull('stocks.deleted_at')
                        ->whereBetween('stocks.stock_date', [$startDate, $endDate])
                        ->selectRaw('COALESCE(SUM(stocks.stock_in), 0)'),

                    'stock_out' => DB::table('stocks')
                        ->whereColumn('stocks.product_id', 'products.id')
                        ->whereNull('stocks.deleted_at')
                        ->whereBetween('stocks.stock_date', [$startDate, $endDate])
                        ->selectRaw('COALESCE(SUM(stocks.stock_out), 0)'),

                    'being_stock' => DB::table('stocks')
                        ->whereColumn('stocks.product_id', 'products.id')
                        ->whereNull('stocks.deleted_at')
                        ->where('stocks.stock_date', '<', $startDate)
                        ->selectRaw('COALESCE(SUM(stocks.stock_balance), 0)'),

                    'after_stock' => DB::table('stocks')
                        ->whereColumn('stocks.product_id', 'products.id')
                        ->whereNull('stocks.deleted_at')
                        ->where('stocks.stock_date', '<=', $endDate)
                        ->selectRaw('COALESCE(SUM(stocks.stock_balance), 0)'),
                ])
                ->groupBy('products.id')
                ->having('after_stock', '>', 0);

            // Apply branch filtering if a specific branch is selected
            if ($branchId != "*") {
                $productsQuery->whereHas('stocks', function ($query) use ($branchId) {
                    $query->where('branch_id', $branchId);
                });
            } elseif ($branchId == "*" && Auth::user()->manage_branch == 2) {
                $productsQuery->whereHas('stocks', function ($query) use ($branchId) {
                    $query->join('user_branches as ub', 'stocks.branch_id', '=', 'ub.branch_id')
                        ->where('ub.user_id', Auth::id());
                });
            }

            return response()->json([
                'status' => true,
                'data' => [
                    'selected_branch' => $branchName,
                    'selected_date' => KhmerDateHelper::getDate($endDate->format('d/m/Y')),
                    'data' => $productsQuery->get(),
                ],
            ]);
        } catch (\Throwable $th) {
            return response()->json([
                'status' => false,
                'message' => $th->getMessage(),
            ], 500);
        }
    }

    public function productQuantityDetail(Request $request)
    {
        try {
            // --- 1. Validation ---
            // Correctly validate the keys that are actually used in the logic.
            $validated = $request->validate([
                'filter.start_date' => 'nullable|date',
                'filter.end_date' => 'nullable|date',
                'branch_id' => 'required',
            ]);

            // --- 2. Setup Variables ---
            $startDate = !empty($validated['filter']['start_date'])
                ? Carbon::parse($validated['filter']['start_date'])->startOfDay()
                : null;

            $endDate = !empty($validated['filter']['end_date'])
                ? Carbon::parse($validated['filter']['end_date'])->endOfDay()
                : null;

            $branchId = $validated['branch_id'];

            // --- 3. Build the Main Query ---
            // Use the DB facade for clarity and join efficiency.
            // Select only the columns that are needed for the report.
            $query = DB::table('products as p')
                ->join('stocks as s', 'p.id', '=', 's.product_id')
                ->select([
                    'p.id as product_id',
                    'p.name_kh as name_kh',
                    's.stock_date',
                    DB::raw('SUM(s.stock_in) as stock_in'),
                    DB::raw('SUM(s.stock_out) as stock_out'),
                ]);

            // --- 4. Apply Filters ---

            // Apply date range filter. This is cleaner than the nested if/else.
            if ($startDate && $endDate) {
                $query->whereBetween('s.stock_date', [$startDate, $endDate]);
            } elseif ($startDate) {
                $query->where('s.stock_date', '>=', $startDate);
            } elseif ($endDate) {
                $query->where('s.stock_date', '<=', $endDate);
            }

            // Apply branch filtering directly to the query for better performance.
            if ($branchId !== "*") {
                $query->where('s.branch_id', $branchId);
            } // Handle cases where the user can only see their assigned branches.
            elseif (Auth::user()->manage_branch == 2) {
                $query->join('user_branches as ub', 's.branch_id', '=', 'ub.branch_id')
                    ->where('ub.user_id', Auth::id());
            }

            // --- 5. Execute the Query ---
            // Group by product and the stock date to get daily totals per product.
            // The query is executed only ONCE here.
            $results = $query->groupBy('p.id', 'p.name_kh', 's.stock_date')
                ->orderBy('s.stock_date', 'desc')
                ->get();

            // --- 6. Calculate Totals from the Collection ---
            // These operations are performed in memory on the retrieved results,
            // which is significantly faster than hitting the database again.
            $totalStockIn = $results->sum('stock_in');
            $totalStockOut = $results->sum('stock_out');
            $totalStockBalance = $totalStockIn - $totalStockOut;

            // --- 7. Prepare Response Data ---
            $branchName = ($branchId == "*")
                ? "គ្រប់សាខា" // "All Branches"
                : Branch::find($branchId)->name_kh ?? 'N/A';

            $displayDate = $endDate
                ? KhmerDateHelper::getDate($endDate->format('d/m/Y'))
                : 'N/A';

            return response()->json([
                'status' => true,
                'data' => [
                    'selected_branch' => $branchName,
                    'selected_date' => $displayDate,
                    'data' => $results,
                    'total_stock_in' => $totalStockIn,
                    'total_stock_out' => $totalStockOut,
                    'total_stock_balance' => $totalStockBalance,
                ],
            ]);
        } catch (\Throwable $th) {
            // Generic error handler for any other exceptions.
            return response()->json([
                'status' => false,
                'message' => $th->getMessage(),
            ], 500);
        }
    }

    public function supplierSummary(Request $request)
    {
        try {
            $currency = Cache::remember('default_system_currency', 86400, function () {
                return Currency::where('default', true)->first();
            });
            if (isset($request->filter['currency_id'])) {
                $currency = Currency::findOrFail($request->filter['currency_id']);
            }
            $endDate = Carbon::parse($request->filter['end_date'] ?? Carbon::now())->format('Y-m-d');

            $data = Supplier::query()
                ->leftJoin('supplier_types as st', 'st.id', 'suppliers.supplier_type_id')
                ->leftJoin('stocks as s', function ($join) use ($currency, $request) {
                    $join->on('s.supplier_id', 'suppliers.id')
                        ->where('s.currency_id', $currency->id)
                        ->when(!empty($request->filter['start_date']) || !empty($request->filter['end_date']), function ($query) use ($request) {
                            $startDate = Carbon::parse($request->filter['start_date'])->format('Y-m-d');
                            $endDate = Carbon::parse($request->filter['end_date'])->format('Y-m-d');
                            if (!empty($request->filter['start_date']) && !empty($request->filter['end_date'])) {
                                return $query->whereBetween('s.stock_date', [$startDate, $endDate]);
                            } elseif (!empty($request->filter['start_date'])) {
                                return $query->whereDate('s.stock_date', $startDate);
                            } elseif (!empty($request->filter['end_date'])) {
                                return $query->whereDate('s.stock_date', $endDate);
                            }
                        });
                })
                ->whereBranch($this->getBranch())
                ->where('suppliers.is_active', true)
                ->select([
                    'suppliers.id as supplier_id',
                    'suppliers.name_kh as supplier_name',
                    'st.name_kh as supplier_type',
                    DB::raw('COALESCE(SUM(s.stock_in),0) as stock_in'),
                    DB::raw('COALESCE(SUM(s.cost_in_price),0) as total_price'),
                ])
                ->groupBy('suppliers.id')
                ->orderBy('st.id')
                ->get();

            return response()->json([
                'status' => true,
                'data' => [
                    'current_date' => KhmerDateHelper::getDate(Carbon::now()->format('d/m/Y')),
                    'selected_date' => KhmerDateHelper::getDate(Carbon::parse($endDate)->format('d/m/Y')),
                    'selected_branch' => $this->getBranch($request) == "*" ? "គ្រប់សាខា" : Branch::find($this->getBranch($request))->name_kh,
                    'currency' => $currency->show,
                    'data' => $data,
                    'total_price' => $data->sum('total_price'),
                ],
            ]);
        } catch (\Throwable $th) {
            return response()->json([
                'status' => false,
                'message' => $th->getMessage(),
            ]);
        }
    }

    public function supplierDetail(Request $request)
    {
        try {
            $currency = Cache::remember('default_system_currency', 86400, function () {
                return Currency::where('default', true)->first();
            });
            if (isset($request->filter['currency_id'])) {
                $currency = Currency::findOrFail($request->filter['currency_id']);
            }

            $data = Product::query()
                ->leftJoin('stocks as s', function ($join) use ($request, $currency) {
                    return $join->on('s.product_id', 'products.id')
                        ->where('s.currency_id', $currency->id)
                        ->when($request->filter['supplier_id'], function ($query) use ($request) {
                            $query->where('s.supplier_id', $request->filter['supplier_id']);
                        })
                        ->when(!empty($request->filter['start_date']) || !empty($request->filter['end_date']), function ($query) use ($request) {
                            $startDate = Carbon::parse($request->filter['start_date'])->format('Y-m-d');
                            $endDate = Carbon::parse($request->filter['end_date'])->format('Y-m-d');
                            if (!empty($request->filter['start_date']) && !empty($request->filter['end_date'])) {
                                return $query->whereBetween('s.stock_date', [$startDate, $endDate]);
                            } elseif (!empty($request->filter['start_date'])) {
                                return $query->whereDate('s.stock_date', $startDate);
                            } elseif (!empty($request->filter['end_date'])) {
                                return $query->whereDate('s.stock_date', $endDate);
                            }
                        });
                })
                ->leftJoin('currencies as c', 's.currency_id', 'c.id')
                ->leftJoin('units as u', 'u.id', 'products.unit_id')
                ->leftJoin('suppliers as sp', function ($join) use ($currency, $request) {
                    return $join->on('s.supplier_id', 'sp.id');

                })
                ->where('products.is_active', true)
                ->select([
                    'products.id as product_id',
                    'products.name_kh as product_name',
                    'c.show as currency_show',
                    'u.name as unit_name',
                    DB::raw('COALESCE(SUM(s.stock_in),0) as stock_in'),
                    DB::raw('COALESCE(SUM(s.cost_in_price),0) as cost_in_price'),

                ])
                ->filter($request->filter)
                ->orderByDesc('stock_in')
                ->groupBy('products.id', 'c.id')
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

    public function customerSummary(Request $request)
    {
        try {
            $currency = Cache::remember('default_system_currency', 86400, function () {
                return Currency::where('default', true)->first();
            });
            if (isset($request->filter['currency_id'])) {
                $currency = Currency::findOrFail($request->filter['currency_id']);
            }
            $endDate = Carbon::parse($request->filter['end_date'] ?? Carbon::now())->format('Y-m-d');

            $data = Customer::query()
                ->leftJoin('customer_types as ct', 'ct.id', 'customers.customer_type_id')
                ->leftJoin('stocks as s', function ($join) use ($currency, $request) {
                    $join->on('s.customer_id', 'customers.id')
                        ->where('s.currency_id', $currency->id)
                        ->when(!empty($request->filter['start_date']) || !empty($request->filter['end_date']), function ($query) use ($request) {
                            $startDate = Carbon::parse($request->filter['start_date'])->format('Y-m-d');
                            $endDate = Carbon::parse($request->filter['end_date'])->format('Y-m-d');
                            if (!empty($request->filter['start_date']) && !empty($request->filter['end_date'])) {
                                return $query->whereBetween('s.stock_date', [$startDate, $endDate]);
                            } elseif (!empty($request->filter['start_date'])) {
                                return $query->whereDate('s.stock_date', $startDate);
                            } elseif (!empty($request->filter['end_date'])) {
                                return $query->whereDate('s.stock_date', $endDate);
                            }
                        });
                })
                ->whereBranch($this->getBranch())
                ->where('customers.is_active', true)
                ->select([
                    'customers.id as customer_id',
                    'customers.name_kh as customer_name',
                    'ct.name_kh as customer_type',
                    DB::raw('COALESCE(SUM(s.stock_out),0) as stock_out'),
                    DB::raw('COALESCE(SUM(s.cost_out_price),0) as total_price'),
                ])
                ->groupBy('customers.id')
                ->orderBy('ct.id')
                ->get();

            return response()->json([
                'status' => true,
                'data' => [
                    'current_date' => KhmerDateHelper::getDate(Carbon::now()->format('d/m/Y')),
                    'selected_date' => KhmerDateHelper::getDate(Carbon::parse($endDate)->format('d/m/Y')),
                    'selected_branch' => $this->getBranch($request) == "*" ? "គ្រប់សាខា" : Branch::find($this->getBranch($request))->name_kh,
                    'currency' => $currency->show,
                    'data' => $data,
                    'total_price' => $data->sum('total_price'),
                ],
            ]);
        } catch (\Throwable $th) {
            return response()->json([
                'status' => false,
                'message' => $th->getMessage(),
            ]);
        }
    }

    public function customerDetail(Request $request)
    {
        try {
            $currency = Cache::remember('default_system_currency', 86400, function () {
                return Currency::where('default', true)->first();
            });
            if (isset($request->filter['currency_id'])) {
                $currency = Currency::findOrFail($request->filter['currency_id']);
            }

            $data = Product::query()
                ->leftJoin('stocks as s', function ($join) use ($request, $currency) {
                    return $join->on('s.product_id', 'products.id')
                        ->where('s.currency_id', $currency->id)
                        ->when($request->filter['customer_id'], function ($query) use ($request) {
                            $query->where('s.customer_id', $request->filter['customer_id']);
                        })
                        ->when(!empty($request->filter['start_date']) || !empty($request->filter['end_date']), function ($query) use ($request) {
                            $startDate = Carbon::parse($request->filter['start_date'])->format('Y-m-d');
                            $endDate = Carbon::parse($request->filter['end_date'])->format('Y-m-d');
                            if (!empty($request->filter['start_date']) && !empty($request->filter['end_date'])) {
                                return $query->whereBetween('s.stock_date', [$startDate, $endDate]);
                            } elseif (!empty($request->filter['start_date'])) {
                                return $query->whereDate('s.stock_date', $startDate);
                            } elseif (!empty($request->filter['end_date'])) {
                                return $query->whereDate('s.stock_date', $endDate);
                            }
                        });
                })
                ->leftJoin('currencies as c', 's.currency_id', 'c.id')
                ->leftJoin('units as u', 'u.id', 'products.unit_id')
                ->leftJoin('customers as cu', function ($join) use ($currency, $request) {
                    return $join->on('s.customer_id', 'cu.id');

                })
                ->where('products.is_active', true)
                ->select([
                    'products.id as product_id',
                    'products.name_kh as product_name',
                    'c.show as currency_show',
                    'u.name as unit_name',
                    DB::raw('COALESCE(SUM(s.stock_out),0) as stock_out'),
                    DB::raw('COALESCE(SUM(s.cost_out_price),0) as cost_out_price'),

                ])
                ->filter($request->filter)
                ->orderByDesc('stock_out')
                ->groupBy('products.id', 'c.id')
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
}
