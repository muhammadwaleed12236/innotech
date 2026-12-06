<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Category;
use App\Models\Warehouse;
use App\Models\Unit;
use App\Models\Brand;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportingController extends Controller
{
    public function onhand()
    {
        $rows = Product::leftJoin('v_stock_onhand as soh', 'soh.product_id', '=', 'products.id')
            ->leftJoin('brands', 'brands.id', '=', 'products.brand_id')
            ->leftJoin('units', 'units.id', '=', 'products.unit_id')
            ->selectRaw('
                products.id,
                products.item_code,
                products.item_name,
                COALESCE(brands.name, "") as brand_name,
                COALESCE(units.name, "") as unit_name,
                COALESCE(soh.onhand_qty, 0) as onhand_qty
            ')
            ->orderBy('products.item_name')
            ->get();

        return view('admin_panel.reporting.onhand', compact('rows'));
    }

    public function inventory_demand_report()
    {
        $user = auth()->user();
        $categories = Category::orderBy('name')->get();
        $brands     = Brand::orderBy('name')->get();
        $units      = Unit::orderBy('name')->get();

        if ($user && ($user->email === 'admin@admin.com' || $user->hasRole('Super Admin') || $user->hasRole('Admin') || $user->can('warehouse.view') || $user->can('warehouse.stock.view'))) {
            $warehouses = Warehouse::orderBy('warehouse_name')->get();
        } else {
            $warehouses = collect();
        }

        return view('admin_panel.reporting.inventory_demand_report', compact('categories', 'brands', 'warehouses', 'units'));
    }

        private function getVariantStockBalances($product, $warehouseId = 'all')
    {
        $dateFrom = null;
        $dateTo = null;
        
        $parsedVariants = [];
        if ($product->color) {
            try {
                $decoded = is_string($product->color) ? json_decode($product->color, true) : $product->color;
                if (is_array($decoded) && count($decoded) > 0 && isset($decoded[0]['name'])) {
                    $parsedVariants = $decoded;
                }
            } catch (\Exception $e) {}
        }
        
        if (count($parsedVariants) == 0) {
            if ($warehouseId && $warehouseId !== 'all') {
                $balance = (float) $product->warehouseStocks->where('warehouse_id', $warehouseId)->sum('total_pieces');
            } else {
                $balance = (float) $product->warehouseStocks->sum('total_pieces');
            }
            return [[
                'name' => $product->item_name,
                'code' => $product->item_code,
                'stock' => $balance,
                "unit_name" => ($product->size_mode === 'by_bandal') ? 'Bundal' : ($product->unit->name ?? "Pcs"),
                "is_carton_mode" => (in_array($product->size_mode, ['by_cartons', 'by_bandal']) || strtolower($product->unit->name ?? "") === "carton"),
                "ppb" => ($product->pieces_per_box > 0 ? $product->pieces_per_box : 1),
                "size_mode" => $product->size_mode,
                'is_variant' => false,
                "purch_price" => null
            ]];
        }
        
        $unitName = ($product->size_mode === 'by_bandal') ? 'Bundal' : ($product->unit->name ?? 'Pcs');
        $results = [];
        
        if ($product->size_mode === 'by_kg') {
            if ($warehouseId && $warehouseId !== 'all') {
                $parentClosing = (float) $product->warehouseStocks->where('warehouse_id', $warehouseId)->sum('total_pieces');
            } else {
                $parentClosing = (float) $product->warehouseStocks->sum('total_pieces');
            }
            [$parentPurchased, $parentPurchaseAmount] = $this->getPurchasedQtyAndNetAmount($product->id, ['from' => null, 'to' => null], $warehouseId);
            $saleStatsQuery = \DB::table('sale_items')->join('sales', 'sales.id', '=', 'sale_items.sale_id')->where('sale_items.product_id', $product->id)->whereIn('sales.sale_status', ['posted', 'returned']);
            if ($warehouseId && $warehouseId !== 'all') $saleStatsQuery->where('sale_items.warehouse_id', $warehouseId);
            $saleStats = $saleStatsQuery->selectRaw('COALESCE(SUM(sale_items.total_pieces),0) as total_qty')->first();
            $parentSold = (float) $saleStats->total_qty;
            $retQuery = \DB::table('stock_movements')->where('product_id', $product->id)->where('type', 'sale_return');
            if ($warehouseId && $warehouseId !== 'all') $retQuery->where('note', 'like', "%Warehouse #{$warehouseId}%");
            $parentReturnedQty = (float) $retQuery->sum('qty');
            $pRetQuery = \DB::table('purchase_return_items as pri')->join('purchase_returns as pr', 'pr.id', '=', 'pri.purchase_return_id')->where('pri.product_id', $product->id);
            if ($warehouseId && $warehouseId !== 'all') $pRetQuery->where('pr.warehouse_id', $warehouseId);
            $parentPReturned = (float) $pRetQuery->sum('pri.qty');
            $adjQuery = \DB::table('stock_movements')->where('product_id', $product->id)->where('type', 'adjustment')->where(function($q) { $q->whereNull('ref_type')->orWhereNotIn('ref_type', ['INIT', 'OPENING_STOCK']); });
            if ($warehouseId && $warehouseId !== 'all') $adjQuery->where('note', 'like', "%Warehouse #{$warehouseId}%");
            $parentAdjustments = (float) $adjQuery->sum('qty');
            $parentOpening = max(0, $parentClosing - $parentPurchased + $parentSold - $parentReturnedQty + $parentPReturned - $parentAdjustments);
        } else {
            $salesQuery = \DB::table('sale_items')->join('sales', 'sales.id', '=', 'sale_items.sale_id')->where('sale_items.product_id', $product->id)->whereIn('sales.sale_status', ['posted', 'returned']);
            if ($warehouseId && $warehouseId !== 'all') $salesQuery->where('sale_items.warehouse_id', $warehouseId);
            $salesList = $salesQuery->select('sale_items.total_pieces', 'sale_items.total', 'sale_items.color')->get();
            $webSalesQuery = \DB::table('ecommerce_order_items as eoi')->join('ecommerce_orders as eo', 'eo.id', '=', 'eoi.ecommerce_order_id')->where('eoi.product_id', $product->id)->where('eo.is_stock_deducted', 1);
            if ($warehouseId && $warehouseId !== 'all' && $warehouseId != 1) $webSalesQuery->whereRaw('1 = 0');
            $webSalesList = $webSalesQuery->select('eoi.quantity as total_pieces', 'eoi.total', 'eoi.color', 'eoi.size')->get();
            $salesListArray = $salesList->toArray();
            foreach ($webSalesList as $wItem) {
                $salesListArray[] = (object) [
                    'total_pieces' => $wItem->total_pieces,
                    'total' => $wItem->total,
                    'color' => json_encode(['color' => $wItem->color ?: '-', 'size' => $wItem->size ?: '-'])
                ];
            }
            $salesList = collect($salesListArray);
            $returnsQuery = \DB::table('sale_return_items as sri')->join('sale_returns as sr', 'sr.id', '=', 'sri.sale_return_id')->where('sri.product_id', $product->id);
            if ($warehouseId && $warehouseId !== 'all') $returnsQuery->where('sri.warehouse_id', $warehouseId);
            $returnsList = $returnsQuery->select('sri.qty', 'sri.color', 'sr.sale_id')->get();
            $purchasesQuery = \DB::table('purchase_items as pi')->join('purchases as pur', 'pur.id', '=', 'pi.purchase_id')->where('pi.product_id', $product->id)->whereIn('pur.status_purchase', ['approved', 'Returned', 'Partial']);
            if ($warehouseId && $warehouseId !== 'all') $purchasesQuery->where('pur.warehouse_id', $warehouseId);
            $purchasesList = $purchasesQuery->select('pi.qty', 'pi.unit', 'pi.pieces_per_box', 'pi.boxes_qty', 'pi.loose_qty', 'pi.line_total', 'pi.color')->get();
            $pReturnsQuery = \DB::table('purchase_return_items as pri')->where('pri.product_id', $product->id);
            $purchaseReturnsList = $pReturnsQuery->select('pri.qty', 'pri.line_total', 'pri.color')->get();
            $adjQuery = \DB::table('stock_movements')->where('product_id', $product->id)->where('type', 'adjustment')->where(function($q) { $q->whereNull('ref_type')->orWhereNotIn('ref_type', ['INIT', 'OPENING_STOCK']); });
            if ($warehouseId && $warehouseId !== 'all') $adjQuery->where('note', 'like', "%Warehouse #{$warehouseId}%");
            $adjList = $adjQuery->select('qty', 'note', 'ref_type')->get();
            $saleIds = $returnsList->pluck('sale_id')->unique()->toArray();
            $saleItemsMap = [];
            if (!empty($saleIds)) {
                $siList = \DB::table('sale_items')->whereIn('sale_id', $saleIds)->where('product_id', $product->id)->select('sale_id', 'color')->get();
                foreach ($siList as $si) {
                    $saleItemsMap[$si->sale_id][] = $si->color;
                }
            }
        }
        
        foreach ($parsedVariants as $v) {
            $vName = $v['name'] ?? $product->item_name;
            $vSize = $v['size'] ?? '-';
            $vColor = $v['color'] ?? '-';
            
            $vUnitName = $v['unit'] ?? $unitName;
            if ($product->size_mode === 'by_bandal' && strtolower($vUnitName) === 'carton') {
                $vUnitName = 'Bundal';
            }
            $isCartonMode = (in_array($product->size_mode, ['by_cartons', 'by_bandal']) || strtolower($vUnitName) === 'carton');
            $ppb = (float) ($product->pieces_per_box ?? 1);
            if ($isCartonMode) {
                $vConv = (float) ($v['conv_factor'] ?? 0);
                if ($vConv > 0) $ppb = $vConv;
            }
            
            if ($product->size_mode === 'by_kg') {
                $factor = isset($v['conv_factor']) ? (float)$v['conv_factor'] : 1.0;
                $factor = $factor > 0 ? $factor : 1.0;
                $initial = $parentOpening / $factor;
                $purchased = $parentPurchased / $factor;
                $sold = $parentSold / $factor;
                $returnedQty = $parentReturnedQty / $factor;
                $pReturned = $parentPReturned / $factor;
                $adjustments = $parentAdjustments / $factor;
                $balance = $parentClosing / $factor;
            } else {
                $purchased = 0;
                foreach ($purchasesList as $pItem) {
                    if ($this->matchSaleItemToVariant($pItem, $v)) {
                        $pUnit = strtolower(trim($pItem->unit ?? ''));
                        $pPPB = (float) ($pItem->pieces_per_box > 0 ? $pItem->pieces_per_box : $ppb);
                        if ($pPPB <= 0) $pPPB = 1;
                        if (in_array($pUnit, ['carton', 'ctn', 'box', 'bandal', 'bundal', 'bndl'])) {
                            if (isset($pItem->boxes_qty) && ($pItem->boxes_qty > 0 || $pItem->loose_qty > 0)) {
                                $pPieces = (((int) $pItem->boxes_qty) * $pPPB) + ((int) $pItem->loose_qty);
                            } else {
                                [$b, $l] = \App\Http\Controllers\PurchaseController::parseCartonQty($pItem->qty);
                                $pPieces = ($b * $pPPB) + $l;
                            }
                        } elseif (in_array($pUnit, ['gm', 'g'])) {
                            $pPieces = ((float) $pItem->qty) / 1000.0;
                        } else {
                            $pPieces = (float) $pItem->qty;
                        }
                        $purchased += $pPieces;
                    }
                }
                
                $pReturned = 0;
                foreach ($purchaseReturnsList as $prItem) {
                    if ($this->matchSaleItemToVariant($prItem, $v)) {
                        $pReturned += (float) $prItem->qty;
                    }
                }
                
                $sold = 0;
                foreach ($salesList as $sItem) {
                    if ($this->matchSaleItemToVariant($sItem, $v)) {
                        $sold += (float) $sItem->total_pieces;
                    }
                }
                
                $returnedQty = 0;
                foreach ($returnsList as $rItem) {
                    $rColor = $rItem->color;
                    if (empty($rColor)) {
                        $saleColors = $saleItemsMap[$rItem->sale_id] ?? [];
                        $rColor = !empty($saleColors) ? $saleColors[0] : '';
                    }
                    $rItemCopy = (object)['qty' => $rItem->qty, 'color' => $rColor];
                    if ($this->matchSaleItemToVariant($rItemCopy, $v)) {
                        $returnedQty += (float) $rItem->qty;
                    }
                }
                
                $adjustments = 0;
                foreach ($adjList as $adjItem) {
                    if ($this->matchAdjustmentToVariant($adjItem, $v)) {
                        $adjustments += (float) $adjItem->qty;
                    }
                }

                // Determine warehouse-specific closing stock accurately
                $whPieces = ($warehouseId && $warehouseId !== 'all')
                    ? (float) $product->warehouseStocks->where('warehouse_id', $warehouseId)->sum('total_pieces')
                    : (float) $product->warehouseStocks->sum('total_pieces');

                $vBatchStock = null;
                if ($product->tracking_type === 'batch') {
                    $bQuery = \App\Models\ProductBatch::where('product_id', $product->id);
                    if (count($parsedVariants) > 1) {
                        $cleanVKey = str_replace(' ', '', $vKey);
                        $bQuery->where(function($q) use ($vKey, $cleanVKey, $vName) {
                            $q->where('variant_key', $vKey)
                              ->orWhere('variant_key', $cleanVKey)
                              ->orWhere('variant_key', $vName);
                        });
                    }
                    if ($warehouseId && $warehouseId !== 'all') {
                        $bQuery->where('warehouse_id', $warehouseId);
                    }
                    $vBatchStock = (float) $bQuery->sum('qty');
                } elseif ($product->tracking_type === 'serial') {
                    $sQuery = \App\Models\ProductSerial::where('product_id', $product->id)->where('status', 'available');
                    if ($warehouseId && $warehouseId !== 'all') {
                        $sQuery->where('warehouse_id', $warehouseId);
                    }
                    $vBatchStock = (float) $sQuery->count();
                }

                if ($vBatchStock !== null) {
                    $balance = max(0, $vBatchStock);
                    $initial = max(0, $balance - $purchased + $sold - $returnedQty + $pReturned - $adjustments);
                } else {
                    $vRawStock = (string) ($v['stock'] ?? '0');
                    if ($isCartonMode && $ppb >= 1) {
                        if (strpos($vRawStock, '.') !== false) {
                            $parts = explode('.', $vRawStock);
                            $boxes = (int) ($parts[0] ?? 0);
                            $looseP = (int) ($parts[1] ?? 0);
                            $initial = ($boxes * $ppb) + $looseP;
                        } else {
                            $initial = (float) $vRawStock * $ppb;
                        }
                    } else {
                        $initial = (float) $vRawStock;
                    }

                    $balance = max(0, $initial + $purchased - $sold + $returnedQty - $pReturned + $adjustments);
                }
            }
            
            $results[] = [
                'name' => $vName . ' (' . $vSize . ' | ' . $vColor . ')',
                'code' => $product->item_code,
                'stock' => $balance,
                "alert" => isset($v["alert"]) ? (float)$v["alert"] : null,
                "unit_name" => $vUnitName,
                "is_carton_mode" => $isCartonMode,
                "ppb" => $ppb,
                "size_mode" => $product->size_mode,
                'is_variant' => true,
                "purch_price" => isset($v["purch_price"]) && $v["purch_price"] !== "" ? (float)$v["purch_price"] : null
            ];
        }
        
        return $results;
    }

    public function fetchInventoryDemand(Request $request)
    {
        $brandId     = $request->brand_id ?: $request->company_id;
        $categoryId  = $request->category_id;
        $warehouseId = $request->warehouse_id;
        $demandOnly  = $request->has('demand_only') ? filter_var($request->demand_only, FILTER_VALIDATE_BOOLEAN) : false;
        $search      = $request->search;

        $query = Product::with(['warehouseStocks', 'unit', 'category_relation', 'brand']);

        if ($brandId && $brandId !== 'all') {
            $query->where('brand_id', $brandId);
        }
        if ($categoryId && $categoryId !== 'all') {
            $query->where('category_id', $categoryId);
        }
        if ($search) {
            $query->where(function($q) use ($search) {
                $q->where('item_name', 'like', "%{$search}%")
                  ->orWhere('item_code', 'like', "%{$search}%");
            });
        }

        $products = $query->orderBy('item_name')->get();

        $rows = [];
        $totalItemsCount   = 0;
        $totalDemandItems  = 0;
        $totalStockDeficit = 0;
        $totalDemandQty    = 0;
        $totalCostAmount   = 0;

        foreach ($products as $product) {
            $variants = $this->getVariantStockBalances($product, $warehouseId);
            
            // Purchase Price / Unit Cost
            $purchPrice = 0;
            if ($product->size_mode === "by_size" || $product->size_mode === "by_m2") {
                $m2PerPiece = (float) ($product->pieces_per_m2 ?? 0);
                $purchPerM2 = (float) ($product->purchase_price_per_m2 ?? 0);
                $purchPrice = $m2PerPiece * $purchPerM2;
            } else {
                $purchPrice = (float) ($product->purchase_price_per_piece ?? 0);
            }
            
            $ppb = $product->pieces_per_box > 0 ? $product->pieces_per_box : 1;
            $minQty = (float) ($product->alert_quantity ?? (($product->alert_carton_quantity ?? 0) * $ppb));
            
            foreach ($variants as $variant) {
                $isCartonMode = $variant["is_carton_mode"];
                $vPPB = $variant["ppb"];
                $vUnitName = $variant["unit_name"];
                $vSizeMode = $variant["size_mode"];
                $stock = $variant["stock"];
                
                if (isset($variant["alert"]) && $variant["alert"] !== null && $variant["alert"] !== "") {
                    $vMinQty = (float)$variant["alert"];
                    if ($isCartonMode || ($vPPB > 1 && $vSizeMode === "by_size")) {
                        $vMinQty = $vMinQty * $vPPB;
                    }
                } else {
                    $vMinQty = $minQty;
                }
                
                $reqQty = max(0, $vMinQty - $stock);
                if ($demandOnly && $reqQty <= 0) {
                    continue;
                }
                
                $vPurchPrice = (isset($variant["purch_price"]) && $variant["purch_price"] !== null) ? $variant["purch_price"] : $purchPrice;
                $costAmount = round($reqQty * $vPurchPrice, 2);
                $formatQty = function($qty) use ($isCartonMode, $vPPB, $vUnitName, $vSizeMode) {
                    if ($isCartonMode) {
                        $ctnLbl = ($vSizeMode === 'by_bandal') ? 'Bndl' : 'Ctn';
                        $cartons = (int) floor($qty / $vPPB);
                        $loose   = (int) round($qty - ($cartons * $vPPB));
                        return ($loose > 0) ? "{$cartons} {$ctnLbl} + {$loose} Pcs" : "{$cartons} {$ctnLbl}";
                    } elseif ($vPPB > 1 && $vSizeMode === "by_size") {
                        $cartons = (int) floor($qty / $vPPB);
                        $loose   = (int) round($qty - ($cartons * $vPPB));
                        return ($loose > 0) ? "{$cartons} Box . {$loose} Pcs" : "{$cartons} Boxes";
                    } else {
                        return number_format($qty, (in_array($vSizeMode, ["by_kg","by_gm","by_ton","by_meter","by_feet"]) ? 2 : 0)) . " {$vUnitName}";
                    }
                };
                
                $formatCartonOnly = function($qty) use ($isCartonMode, $vPPB, $vUnitName, $vSizeMode) {
                    if ($isCartonMode) {
                        $ctnLbl = ($vSizeMode === 'by_bandal') ? 'Bndl' : 'Ctn';
                        $cartons = round($qty / $vPPB, 2);
                        return "{$cartons} {$ctnLbl}";
                    } elseif ($vPPB > 1 && $vSizeMode === "by_size") {
                        $cartons = round($qty / $vPPB, 2);
                        return "{$cartons} Boxes";
                    } else {
                        return number_format($qty, (in_array($vSizeMode, ["by_kg","by_gm","by_ton","by_meter","by_feet"]) ? 2 : 0)) . " {$vUnitName}";
                    }
                };
                
                $formattedStock = $formatQty($stock);
                $formattedMin = $formatCartonOnly($vMinQty);
                $formattedReq = $formatCartonOnly($reqQty);
                $rows[] = [
                    "id"          => $product->id,
                    "code"        => $variant["code"] ?: "0",
                    "item_name"   => $variant["name"],
                    "category"    => $product->category_relation->name ?? "-",
                    "company"     => $product->brand->name ?? "-",
                    "unit"        => ($product->size_mode === 'by_bandal') ? 'Bundal' : ($product->unit->name ?? "Pcs"),
                    "stock"       => round($stock, 2),
                    "formatted_stock" => $formattedStock,
                    "p_price"     => round($vPurchPrice, 2),
                    "min_qty"     => round($vMinQty, 2),
                    "formatted_min_qty" => $formattedMin,
                    "req_qty"     => round($reqQty, 2),
                    "formatted_req_qty" => $formattedReq,
                    "cost_amount" => $costAmount,
                    "status"      => $stock <= 0 ? "out_of_stock" : ($stock < $vMinQty ? "low_stock" : "adequate"),
                ];
                
                $totalItemsCount++;
                if ($reqQty > 0) {
                    $totalDemandItems++;
                }
                if ($stock < 0) {
                    $totalStockDeficit += abs($stock);
                }
                $totalDemandQty  += $reqQty;
                $totalCostAmount += $costAmount;
            }
        }
        return response()->json([
            'success' => true,
            'rows'    => $rows,
            'summary' => [
                'total_items'        => $totalItemsCount,
                'demand_items_count' => $totalDemandItems,
                'total_deficit'      => round($totalStockDeficit, 2),
                'total_demand_qty'   => round($totalDemandQty, 2),
                'total_cost_amount'  => round($totalCostAmount, 2),
            ],
            'generated_on' => now()->format('d-m-Y H:i:s'),
        ]);
    }

    public function item_stock_report()
    {
        $user = auth()->user();
        $categories = Category::orderBy('name')->get();
        $units      = Unit::orderBy('name')->get();

        // Warehouse Permission Filter: Show warehouses only if user has warehouse permission
        if ($user && ($user->email === 'admin@admin.com' || $user->hasRole('Super Admin') || $user->hasRole('Admin') || $user->can('warehouse.view') || $user->can('warehouse.stock.view'))) {
            $warehouses = Warehouse::orderBy('warehouse_name')->get();
        } else {
            $warehouses = collect();
        }

        return view('admin_panel.reporting.item_stock_report', compact('categories', 'warehouses', 'units'));
    }

    /**
     * Helper to format carton + loose pieces string
     */
    public static function formatCartonQty($pieces, $ppb, $ctnLbl = 'Ctn')
    {
        $ppb = (float)$ppb > 0 ? (float)$ppb : 1;
        $pieces = (float)$pieces;
        $isNegative = $pieces < 0;
        $abs = abs($pieces);

        $cartons = (int) floor($abs / $ppb);
        $loose   = (int) round($abs - ($cartons * $ppb));

        if ($cartons > 0 && $loose > 0) {
            $text = "{$cartons} {$ctnLbl} + {$loose} Pcs";
        } elseif ($cartons > 0) {
            $text = "{$cartons} {$ctnLbl}";
        } else {
            $text = "{$loose} Pcs";
        }

        return ($isNegative ? '-' : '') . $text;
    }

    // AJAX endpoint to fetch report rows
    public function fetchItemStock(Request $request)
    {
        $productId   = $request->product_id;
        $variantKey  = $request->variant_key;
        $categoryId  = $request->category_id;
        $warehouseId = $request->warehouse_id;
        $unitType    = $request->unit_type; // 'all', 'cartons', 'cartons_pcs', 'weight_kg', 'area_m2'
        $reportMode  = $request->report_mode ?: 'summary'; // 'summary' vs 'ledger'
        $dateFrom    = $request->date_from;
        $dateTo      = $request->date_to;
        $stockAvailability = $request->stock_availability ?: ($request->has_items ? 'has_items' : 'all'); // 'all', 'has_items', 'out_of_stock'

        $branchId = $this->getBranchScopeId();
        $allowedWarehouseIds = null;
        if ($branchId !== null) {
            $allowedWarehouseIds = DB::table('warehouses')->where('branch_id', $branchId)->pluck('id')->toArray();
            if (empty($allowedWarehouseIds)) {
                $allowedWarehouseIds = [-1];
            }
            if ($warehouseId && $warehouseId !== 'all' && !in_array((int)$warehouseId, $allowedWarehouseIds)) {
                $warehouseId = -1;
            }
        }

        $productsQuery = Product::with(['warehouseStocks', 'unit', 'category_relation']);

        if ($productId && $productId !== 'all') {
            $productsQuery->where('id', $productId);
        }
        if ($categoryId && $categoryId !== 'all') {
            $productsQuery->where('category_id', $categoryId);
        }

        // Fast server-side filter when looking strictly for items with available stock
        if ($stockAvailability === 'has_items') {
            $productsQuery->where(function ($outer) use ($warehouseId, $allowedWarehouseIds) {
                $outer->whereHas('warehouseStocks', function($q) use ($warehouseId, $allowedWarehouseIds) {
                    if ($warehouseId && $warehouseId !== 'all') {
                        $q->where('warehouse_id', $warehouseId);
                    } elseif ($allowedWarehouseIds !== null) {
                        $q->whereIn('warehouse_id', $allowedWarehouseIds);
                    }
                    $q->where('total_pieces', '>', 0);
                })->orWhereIn('id', function ($sub) {
                    $sub->select('product_id')->from('purchase_items');
                });
            });
        } elseif ($stockAvailability === 'out_of_stock') {
            $productsQuery->whereDoesntHave('warehouseStocks', function($q) use ($warehouseId, $allowedWarehouseIds) {
                if ($warehouseId && $warehouseId !== 'all') {
                    $q->where('warehouse_id', $warehouseId);
                } elseif ($allowedWarehouseIds !== null) {
                    $q->whereIn('warehouse_id', $allowedWarehouseIds);
                }
                $q->where('total_pieces', '>', 0);
            });
        }

        // Unit Mode Filter
        if ($unitType && $unitType !== 'all') {
            if ($unitType === 'weight_kg') {
                $productsQuery->whereIn('size_mode', ['by_kg', 'by_gm', 'by_ton']);
            } elseif ($unitType === 'area_m2') {
                $productsQuery->whereIn('size_mode', ['by_size', 'by_m2']);
            } elseif ($unitType === 'cartons') {
                $productsQuery->where(function($q) {
                    $q->whereIn('size_mode', ['by_cartons', 'by_bandal'])
                      ->orWhereHas('unit', function($qu) {
                          $qu->whereIn(DB::raw('LOWER(name)'), ['carton', 'ctn', 'box', 'bundal', 'bndl']);
                      })
                      ->orWhere('pieces_per_box', '>', 1);
                });
            } elseif ($unitType === 'cartons_pcs') {
                $productsQuery->whereIn('size_mode', ['by_cartons', 'by_pieces', 'std', 'by_bandal']);
            }
        }

        $products = $productsQuery->orderBy('item_name')->get();

        $rows = [];
        $grandTotalValue   = 0;
        $totalCurrentStock = 0;
        $totalAdjustments  = 0;
        $totalSoldAmount   = 0;

        foreach ($products as $product) {
            // Determine default purchase price per piece
            $productPurchPrice = 0;
            if ($product->size_mode === 'by_size' || $product->size_mode === 'by_m2') {
                $m2PerPiece         = (float) ($product->pieces_per_m2 ?? 0);
                $purchPerM2         = (float) ($product->purchase_price_per_m2 ?? 0);
                $productPurchPrice  = $m2PerPiece * $purchPerM2;
            } else {
                $productPurchPrice = (float) ($product->purchase_price_per_piece ?? 0);
                if ($productPurchPrice <= 0 && (float)($product->purchase_price_per_box ?? 0) > 0 && (float)($product->pieces_per_box ?? 0) > 0) {
                    $productPurchPrice = (float)$product->purchase_price_per_box / (float)$product->pieces_per_box;
                }
                if ($productPurchPrice <= 0 && (float)($product->trade_price ?? 0) > 0) {
                    $productPurchPrice = (float)$product->trade_price;
                }
            }

            // Determine size mode & unit display label
            $unitName = ($product->size_mode === 'by_bandal') ? 'Bundal' : ($product->unit->name ?? 'Pcs');
            $sizeMode = $product->size_mode ?: 'std';

            // Check if product has variants
            $parsedVariants = [];
            if ($product->color) {
                try {
                    $decoded = json_decode($product->color, true);
                    if (is_array($decoded) && count($decoded) > 0 && isset($decoded[0]['name'])) {
                        $parsedVariants = $decoded;
                    }
                } catch (\Exception $e) {}
            }

            if (count($parsedVariants) > 0) {
                if ($product->size_mode === 'by_kg') {
                    // Fetch parent level weight stock and transactions
                    if ($warehouseId && $warehouseId !== 'all') {
                        $parentClosing = (float) $product->warehouseStocks->where('warehouse_id', $warehouseId)->sum('total_pieces');
                    } else {
                        $parentClosing = (float) $product->warehouseStocks->sum('total_pieces');
                    }

                    [$parentPurchased, $parentPurchaseAmount] = $this->getPurchasedQtyAndNetAmount($product->id, ['from' => $dateFrom, 'to' => $dateTo], $warehouseId);

                    // Parent Sold qty & amount
                    $saleStatsQuery = DB::table('sale_items')
                        ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
                        ->where('sale_items.product_id', $product->id)
                        ->whereIn('sales.sale_status', ['posted', 'returned']);
                    if ($warehouseId && $warehouseId !== 'all') $saleStatsQuery->where('sale_items.warehouse_id', $warehouseId);
                    if ($dateFrom) $saleStatsQuery->whereDate('sale_items.created_at', '>=', $dateFrom);
                    if ($dateTo)   $saleStatsQuery->whereDate('sale_items.created_at', '<=', $dateTo);
                    $saleStats = $saleStatsQuery->selectRaw('COALESCE(SUM(sale_items.total_pieces),0) as total_qty, COALESCE(SUM(sale_items.total),0) as total_amount')->first();
                    $parentSold       = (float) $saleStats->total_qty;
                    $parentSaleAmount = (float) $saleStats->total_amount;

                    // Parent Returned qty
                    $retQuery = DB::table('stock_movements')
                        ->where('product_id', $product->id)
                        ->where('type', 'sale_return');
                    if ($warehouseId && $warehouseId !== 'all') {
                        $retQuery->where('note', 'like', "%Warehouse #{$warehouseId}%");
                    }
                    if ($dateFrom) $retQuery->whereDate('created_at', '>=', $dateFrom);
                    if ($dateTo)   $retQuery->whereDate('created_at', '<=', $dateTo);
                    $parentReturnedQty = (float) $retQuery->sum('qty');

                    // Parent Purchase Returned qty
                    $pRetQuery = DB::table('purchase_return_items as pri')
                        ->join('purchase_returns as pr', 'pr.id', '=', 'pri.purchase_return_id')
                        ->where('pri.product_id', $product->id);
                    if ($warehouseId && $warehouseId !== 'all') {
                        $pRetQuery->where('pr.warehouse_id', $warehouseId);
                    }
                    if ($dateFrom) $pRetQuery->whereDate('pr.created_at', '>=', $dateFrom);
                    if ($dateTo)   $pRetQuery->whereDate('pr.created_at', '<=', $dateTo);
                    $parentPReturned = (float) $pRetQuery->sum('pri.qty');

                    // Parent Adjustments
                    $adjQuery = DB::table('stock_movements')
                        ->where('product_id', $product->id)
                        ->where('type', 'adjustment')
                        ->where(function($q) {
                            $q->whereNull('ref_type')->orWhereNotIn('ref_type', ['INIT', 'OPENING_STOCK']);
                        });
                    if ($warehouseId && $warehouseId !== 'all') {
                        $adjQuery->where('note', 'like', "%Warehouse #{$warehouseId}%");
                    }
                    if ($dateFrom) $adjQuery->whereDate('created_at', '>=', $dateFrom);
                    if ($dateTo)   $adjQuery->whereDate('created_at', '<=', $dateTo);
                    $parentAdjustments = (float) $adjQuery->sum('qty');

                    // Parent Opening stock
                    $parentOpening = max(0, $parentClosing - $parentPurchased + $parentSold - $parentReturnedQty + $parentPReturned - $parentAdjustments);
                } else {
                    // Fetch all sales and returns for this product to distribute
                    $salesQuery = DB::table('sale_items')
                        ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
                        ->where('sale_items.product_id', $product->id)
                        ->whereIn('sales.sale_status', ['posted', 'returned']);
                    if ($warehouseId && $warehouseId !== 'all') {
                        $salesQuery->where('sale_items.warehouse_id', $warehouseId);
                    }
                    if ($dateFrom) $salesQuery->whereDate('sale_items.created_at', '>=', $dateFrom);
                    if ($dateTo)   $salesQuery->whereDate('sale_items.created_at', '<=', $dateTo);
                    $salesList = $salesQuery->select('sale_items.total_pieces', 'sale_items.total', 'sale_items.color')->get();

                    // Fetch confirmed web sales
                    $webSalesQuery = DB::table('ecommerce_order_items as eoi')
                        ->join('ecommerce_orders as eo', 'eo.id', '=', 'eoi.ecommerce_order_id')
                        ->where('eoi.product_id', $product->id)
                        ->where('eo.is_stock_deducted', 1);

                    if ($warehouseId && $warehouseId !== 'all' && $warehouseId != 1) {
                        $webSalesQuery->whereRaw('1 = 0');
                    }
                    if ($dateFrom) $webSalesQuery->whereDate('eo.created_at', '>=', $dateFrom);
                    if ($dateTo)   $webSalesQuery->whereDate('eo.created_at', '<=', $dateTo);

                    $webSalesList = $webSalesQuery->select('eoi.quantity as total_pieces', 'eoi.total', 'eoi.color', 'eoi.size')->get();

                    $salesListArray = $salesList->toArray();
                    foreach ($webSalesList as $wItem) {
                        $salesListArray[] = (object) [
                            'total_pieces' => $wItem->total_pieces,
                            'total' => $wItem->total,
                            'color' => json_encode([
                                'color' => $wItem->color ?: '-',
                                'size' => $wItem->size ?: '-'
                            ])
                        ];
                    }
                    $salesList = collect($salesListArray);

                    $returnsQuery = DB::table('sale_return_items as sri')
                        ->join('sale_returns as sr', 'sr.id', '=', 'sri.sale_return_id')
                        ->where('sri.product_id', $product->id);
                    if ($warehouseId && $warehouseId !== 'all') {
                        $returnsQuery->where('sri.warehouse_id', $warehouseId);
                    }
                    if ($dateFrom) $returnsQuery->whereDate('sr.created_at', '>=', $dateFrom);
                    if ($dateTo)   $returnsQuery->whereDate('sr.created_at', '<=', $dateTo);
                    $returnsList = $returnsQuery->select('sri.qty', 'sri.color', 'sr.sale_id')->get();

                    // Fetch all approved/returned purchases (exclude soft-deleted & scope by branch)
                    $purchasesQuery = DB::table('purchase_items as pi')
                        ->join('purchases as pur', 'pur.id', '=', 'pi.purchase_id')
                        ->whereNull('pur.deleted_at')
                        ->where('pi.product_id', $product->id)
                        ->whereIn('pur.status_purchase', ['approved', 'posted', 'Returned', 'Partial']);
                    if ($branchId !== null) {
                        $purchasesQuery->where('pur.branch_id', $branchId);
                    }
                    if ($warehouseId && $warehouseId !== 'all') {
                        $purchasesQuery->where('pur.warehouse_id', $warehouseId);
                    }
                    if ($dateFrom) $purchasesQuery->whereDate('pur.created_at', '>=', $dateFrom);
                    if ($dateTo)   $purchasesQuery->whereDate('pur.created_at', '<=', $dateTo);
                    $purchasesList = $purchasesQuery->select(
                        'pi.qty', 'pi.unit', 'pi.pieces_per_box', 'pi.boxes_qty', 'pi.loose_qty', 'pi.line_total', 'pi.color',
                        'pi.trade_value', 'pi.price', 'pi.item_discount', 'pi.our_disc_amount', 'pi.customer_disc_amount', 'pi.company_disc_amount', 'pi.custom_disc_breakdown',
                        'pi.gst_amount', 'pi.sales_tax_on_retail', 'pi.sales_tax_on_trade',
                        'pi.wht_amount as item_wht_amount', 'pi.wht_percent as item_wht_percent',
                        'pur.wht_percent', 'pur.wht_amount', 'pur.total_value_after_discount', 'pur.total_gst'
                    )->get();

                    // Fetch all purchase returns
                    $pReturnsQuery = DB::table('purchase_return_items as pri')->where('pri.product_id', $product->id);
                    if ($dateFrom) $pReturnsQuery->whereDate('pri.created_at', '>=', $dateFrom);
                    if ($dateTo)   $pReturnsQuery->whereDate('pri.created_at', '<=', $dateTo);
                    $purchaseReturnsList = $pReturnsQuery->select('pri.qty', 'pri.line_total', 'pri.color')->get();

                    // Fetch Stock Adjustments
                    $adjQuery = DB::table('stock_movements')
                        ->where('product_id', $product->id)
                        ->where('type', 'adjustment')
                        ->where(function($q) {
                            $q->whereNull('ref_type')->orWhereNotIn('ref_type', ['INIT', 'OPENING_STOCK']);
                        });
                    if ($warehouseId && $warehouseId !== 'all') {
                        $adjQuery->where('note', 'like', "%Warehouse #{$warehouseId}%");
                    }
                    if ($dateFrom) $adjQuery->whereDate('created_at', '>=', $dateFrom);
                    if ($dateTo)   $adjQuery->whereDate('created_at', '<=', $dateTo);
                    $adjList = $adjQuery->select('qty', 'note', 'ref_type')->get();

                    $saleIds = $returnsList->pluck('sale_id')->unique()->toArray();
                    $saleItemsMap = [];
                    if (!empty($saleIds)) {
                        $siList = DB::table('sale_items')
                            ->whereIn('sale_id', $saleIds)
                            ->where('product_id', $product->id)
                            ->select('sale_id', 'color')
                            ->get();
                        foreach ($siList as $si) {
                            $saleItemsMap[$si->sale_id][] = $si->color;
                        }
                    }
                }
                foreach ($parsedVariants as $v) {
                    $vName = $v['name'] ?? $product->item_name;
                    $vSize = $v['size'] ?? '-';
                    $vColor = $v['color'] ?? '-';
                    $vKey = trim($vName) . '|' . trim($vSize) . '|' . trim($vColor);

                    if ($variantKey && $variantKey !== 'all' && $variantKey !== '') {
                        if ($vKey !== trim($variantKey) && trim($v['name'] ?? '') !== trim($variantKey)) {
                            continue;
                        }
                    }

                    // Variant Unit Logic
                    $vUnitName = $v['unit'] ?? $unitName;
                    if ($product->size_mode === 'by_bandal' && strtolower($vUnitName) === 'carton') {
                        $vUnitName = 'Bundal';
                    }
                    // Cartons / Loose / Unit Formatting
                    $ppb = (float) ($product->pieces_per_box ?? 1);
                    $vConv = (float) ($v['conv_factor'] ?? 0);
                    if ($vConv > 0) $ppb = $vConv;
                    if ($ppb <= 0) $ppb = 1;
                    $isCartonMode = (in_array($product->size_mode, ['by_cartons', 'by_bandal']) || strtolower($vUnitName) === 'carton' || $ppb > 1);

                    if ($product->size_mode === 'by_kg') {
                        $factor = isset($v['conv_factor']) ? (float)$v['conv_factor'] : 1.0;
                        $factor = $factor > 0 ? $factor : 1.0;

                        $initial        = $parentOpening / $factor;
                        $purchased      = $parentPurchased / $factor;
                        $purchaseAmount = $parentPurchaseAmount;
                        $sold           = $parentSold / $factor;
                        $saleAmount     = $parentSaleAmount;
                        $returnedQty    = $parentReturnedQty / $factor;
                        $pReturned      = $parentPReturned / $factor;
                        $adjustments    = $parentAdjustments / $factor;
                        $balance        = $parentClosing / $factor;
                    } else {
                        // Purchased for variant
                        $purchased = 0; $purchaseAmount = 0;
                        foreach ($purchasesList as $pItem) {
                            if ($this->matchSaleItemToVariant($pItem, $v)) {
                                $pUnit = strtolower(trim($pItem->unit ?? ''));
                                $pPPB = (float) ($pItem->pieces_per_box > 0 ? $pItem->pieces_per_box : $ppb);
                                if ($pPPB <= 0) $pPPB = 1;

                                if (in_array($pUnit, ['carton', 'ctn', 'box', 'bandal', 'bundal', 'bndl'])) {
                                    if (isset($pItem->boxes_qty) && ($pItem->boxes_qty > 0 || $pItem->loose_qty > 0)) {
                                        $pPieces = (((int) $pItem->boxes_qty) * $pPPB) + ((int) $pItem->loose_qty);
                                    } else {
                                        [$b, $l] = \App\Http\Controllers\PurchaseController::parseCartonQty($pItem->qty);
                                        $pPieces = ($b * $pPPB) + $l;
                                    }
                                } elseif (in_array($pUnit, ['gm', 'g'])) {
                                    $pPieces = ((float) $pItem->qty) / 1000.0;
                                } else {
                                    $pPieces = (float) $pItem->qty;
                                }

                                // Stock Valuation = Gross Trade Price (TP) - Own Margin (Dist Disc%) + Purchase Tax (GST/MRP/Red) + Adv Tax (0.1%)
                                $pTrade = (float)($pItem->trade_value ?: (($pItem->price ?? 0) * (float)$pItem->qty));
                                $pDisc = (float)($pItem->item_discount ?? 0);
                                $pOurDisc = (float)($pItem->our_disc_amount ?? 0);
                                $pCustomArr = is_string($pItem->custom_disc_breakdown ?? null) ? (json_decode($pItem->custom_disc_breakdown, true) ?: []) : [];
                                if ($pOurDisc <= 0 && $pDisc > 0 && (float)($pItem->customer_disc_amount ?? 0) <= 0 && empty($pCustomArr)) {
                                    $pOurDisc = $pDisc;
                                }
                                $pGst = (float)($pItem->sales_tax_on_retail > 0 ? $pItem->sales_tax_on_retail : ($pItem->sales_tax_on_trade ?: ($pItem->gst_amount ?? 0)));
                                $beforeWht = max(0, $pTrade - $pOurDisc) + $pGst;
                                $pWht = 0;
                                if ((float)($pItem->item_wht_amount ?? 0) > 0) {
                                    $pWht = (float)$pItem->item_wht_amount;
                                } elseif ((float)($pItem->item_wht_percent ?? 0) > 0) {
                                    $pWht = $beforeWht * ((float)$pItem->item_wht_percent / 100.0);
                                } else {
                                    $purBeforeWht = (float)($pItem->total_value_after_discount ?? 0) + (float)($pItem->total_gst ?? 0);
                                    if ((float)($pItem->wht_amount ?? 0) > 0 && $purBeforeWht > 0) {
                                        $pWht = ((float)$pItem->line_total / $purBeforeWht) * (float)$pItem->wht_amount;
                                    } elseif ((float)($pItem->wht_percent ?? 0) > 0) {
                                        $pWht = $beforeWht * ((float)$pItem->wht_percent / 100.0);
                                    }
                                }
                                $pLandingCost = $beforeWht + $pWht;

                                $purchased += $pPieces;
                                $purchaseAmount += $pLandingCost;
                            }
                        }

                        // Purchase Returned for variant
                        $pReturned = 0; $pReturnAmount = 0;
                        foreach ($purchaseReturnsList as $prItem) {
                            if ($this->matchSaleItemToVariant($prItem, $v)) {
                                $pReturned += (float) $prItem->qty;
                                $pReturnAmount += (float) $prItem->line_total;
                            }
                        }

                        // Sold for variant
                        $sold = 0; $saleAmount = 0;
                        foreach ($salesList as $sItem) {
                            if ($this->matchSaleItemToVariant($sItem, $v)) {
                                $sold += (float) $sItem->total_pieces;
                                $saleAmount += (float) $sItem->total;
                            }
                        }

                        // Returned for variant
                        $returnedQty = 0;
                        foreach ($returnsList as $rItem) {
                            $rColor = $rItem->color;
                            if (empty($rColor)) {
                                $saleColors = $saleItemsMap[$rItem->sale_id] ?? [];
                                $rColor = !empty($saleColors) ? $saleColors[0] : '';
                            }
                            $rItemCopy = (object)['qty' => $rItem->qty, 'color' => $rColor];
                            if ($this->matchSaleItemToVariant($rItemCopy, $v)) {
                                $returnedQty += (float) $rItem->qty;
                            }
                        }

                        // Adjustments for variant
                        $adjustments = 0;
                        foreach ($adjList as $adjItem) {
                            if ($this->matchAdjustmentToVariant($adjItem, $v)) {
                                $adjustments += (float) $adjItem->qty;
                            }
                        }

                        // Determine warehouse-specific closing stock accurately
                        $whPieces = ($warehouseId && $warehouseId !== 'all')
                            ? (float) $product->warehouseStocks->where('warehouse_id', $warehouseId)->sum('total_pieces')
                            : (float) $product->warehouseStocks->sum('total_pieces');

                        $vBatchStock = null;
                        if ($product->tracking_type === 'batch') {
                            $bQuery = \App\Models\ProductBatch::where('product_id', $product->id);
                            if (count($parsedVariants) > 1) {
                                $cleanVKey = str_replace(' ', '', $vKey);
                                $bQuery->where(function($q) use ($vKey, $cleanVKey, $vName) {
                                    $q->where('variant_key', $vKey)
                                      ->orWhere('variant_key', $cleanVKey)
                                      ->orWhere('variant_key', $vName);
                                });
                            }
                            if ($warehouseId && $warehouseId !== 'all') {
                                $bQuery->where('warehouse_id', $warehouseId);
                            }
                            $vBatchStock = (float) $bQuery->sum('qty');
                        } elseif ($product->tracking_type === 'serial') {
                            $sQuery = \App\Models\ProductSerial::where('product_id', $product->id)->where('status', 'available');
                            if ($warehouseId && $warehouseId !== 'all') {
                                $sQuery->where('warehouse_id', $warehouseId);
                            }
                            $vBatchStock = (float) $sQuery->count();
                        }

                        if ($vBatchStock !== null) {
                            $balance = max(0, $vBatchStock);
                            $initial = max(0, $balance - $purchased + $sold - $returnedQty + $pReturned - $adjustments);
                        } elseif (count($parsedVariants) === 1) {
                            // Single variant is the product itself: live stock matches warehouse_stocks
                            $balance = $whPieces;
                            $initial = max(0, $balance - $purchased + $sold - $returnedQty + $pReturned - $adjustments);
                        } else {
                            $vRawStock = (string) ($v['stock'] ?? '0');
                            if ($isCartonMode && $ppb >= 1) {
                                if (strpos($vRawStock, '.') !== false) {
                                    $parts = explode('.', $vRawStock);
                                    $boxes = (int) ($parts[0] ?? 0);
                                    $looseP = (int) ($parts[1] ?? 0);
                                    $initial = ($boxes * $ppb) + $looseP;
                                } else {
                                    $initial = (float) $vRawStock * $ppb;
                                }
                            } else {
                                $initial = (float) $vRawStock;
                            }

                            $balance = max(0, $initial + $purchased - $sold + $returnedQty - $pReturned + $adjustments);
                        }
                    }

                    // Stock Availability Filter for Variants
                    if (($stockAvailability === 'has_items' || $request->has_items == '1') && $balance <= 0) {
                        continue;
                    }
                    if ($stockAvailability === 'out_of_stock' && $balance > 0) {
                        continue;
                    }

                    // Weighted Average Purchase Price
                    $vPurchPrice = (float) ($v['purch_price'] ?? $productPurchPrice);
                    if ($vPurchPrice <= 0 && (float)($product->trade_price ?? 0) > 0) {
                        $vPurchPrice = (float) $product->trade_price;
                    }
                    $initialAmount = $initial * $vPurchPrice;
                    $totalQtyIn = $initial + $purchased;
                    $totalAmountIn = $initialAmount + $purchaseAmount;
                    $averagePrice = $totalQtyIn > 0 ? ($totalAmountIn / $totalQtyIn) : $vPurchPrice;

                    $stockValue = $balance > 0 ? ($balance * $averagePrice) : 0;
                    $grandTotalValue += $stockValue;
                    $totalCurrentStock += $balance;
                    $totalAdjustments  += $adjustments;
                    $totalSoldAmount   += $saleAmount;

                    if ($isCartonMode && $ppb > 1) {
                        $ctnLbl = ($product->size_mode === 'by_bandal') ? 'Bndl' : 'Ctn';
                        $absBal  = abs($balance);
                        $cartons = (int) floor($absBal / $ppb);
                        $loose   = (int) round($absBal - ($cartons * $ppb));
                        $prefix  = ($balance < 0) ? '-' : '';
                        $totalPcsFormatted = number_format($balance, 0) . ' Pcs';

                        if ($cartons > 0 && $loose > 0) {
                            $formattedStock = "{$prefix}{$cartons} {$ctnLbl} / {$loose} Pcs ({$totalPcsFormatted})";
                            $closingDisplay = "<div class='fw-bold text-primary'>{$prefix}{$cartons} {$ctnLbl} / {$loose} Pcs</div><small class='text-muted' style='font-size:11px;'>({$totalPcsFormatted} &bull; {$ppb}/{$ctnLbl})</small>";
                            $cartonDisplay = "{$prefix}{$cartons} {$ctnLbl} + {$loose} Pcs <span class='text-muted small'>({$ppb} pcs/" . strtolower($ctnLbl) . ")</span>";
                        } elseif ($cartons > 0) {
                            $formattedStock = "{$prefix}{$cartons} {$ctnLbl} ({$totalPcsFormatted})";
                            $closingDisplay = "<div class='fw-bold text-primary'>{$prefix}{$cartons} {$ctnLbl}</div><small class='text-muted' style='font-size:11px;'>({$totalPcsFormatted} &bull; {$ppb}/{$ctnLbl})</small>";
                            $cartonDisplay = "{$prefix}{$cartons} {$ctnLbl} <span class='text-muted small'>({$ppb} pcs/" . strtolower($ctnLbl) . ")</span>";
                        } else {
                            $formattedStock = "{$prefix}0 {$ctnLbl} / {$loose} Pcs ({$totalPcsFormatted})";
                            $closingDisplay = "<div class='fw-bold text-primary'>{$prefix}0 {$ctnLbl} / {$loose} Pcs</div><small class='text-muted' style='font-size:11px;'>({$totalPcsFormatted} &bull; {$ppb}/{$ctnLbl})</small>";
                            $cartonDisplay = "{$prefix}{$loose} Pcs <span class='text-muted small'>(0 {$ctnLbl})</span>";
                        }
                    } elseif ($ppb > 1 && $product->size_mode === 'by_size') {
                        $absBal  = abs($balance);
                        $cartons = (int) floor($absBal / $ppb);
                        $loose   = (int) round($absBal - ($cartons * $ppb));
                        $prefix  = ($balance < 0) ? '-' : '';
                        $formattedStock = ($loose > 0) ? "{$prefix}{$cartons} Box . {$loose} Pcs" : "{$prefix}{$cartons} Boxes";
                        $closingDisplay = "<div class='fw-bold text-primary'>{$formattedStock}</div><small class='text-muted' style='font-size:11px;'>({$balance} Pcs)</small>";
                        $cartonDisplay = ($loose > 0) ? "{$prefix}{$cartons} Box + {$loose} Pcs" : "{$prefix}{$cartons} Box";
                    } else {
                        $cartons = '-';
                        $loose   = $balance;
                        $formattedStock = number_format($balance, (in_array($product->size_mode, ['by_kg','by_gm','by_ton','by_meter','by_feet']) ? 2 : 0)) . " {$vUnitName}";
                        $closingDisplay = "<div class='fw-bold text-primary'>{$formattedStock}</div>";
                        $cartonDisplay = '—';
                    }

                    // Stock Status Badge
                    $status = 'healthy';
                    $ppb = $product->pieces_per_box > 0 ? $product->pieces_per_box : 1;
                    $minQ = $product->alert_quantity ?? (($product->alert_carton_quantity ?? 0) * $ppb);
                    if ($balance <= 0) $status = 'out_of_stock';
                    elseif ($minQ > 0 && $balance < $minQ) $status = 'low_stock';

                    $rows[] = [
                        'id'              => $product->id,
                        'item_code'       => $product->item_code,
                        'item_name'       => $vName . ' (' . $vSize . ' | ' . $vColor . ')',
                        'category_name'   => $product->category_relation->name ?? 'Standard',
                        'unit_name'       => $vUnitName,
                        'size_mode'       => $sizeMode,
                        'initial_stock'   => $initial,
                        'purchased'       => $purchased,
                        'purchase_amount' => $purchaseAmount,
                        'sold'            => $sold,
                        'sale_amount'     => $saleAmount,
                        'returned_qty'    => $returnedQty,
                        'purch_returned_qty' => $pReturned,
                        'adjustments'     => $adjustments,
                        'balance'         => $balance,
                        'formatted_stock' => $formattedStock,
                        'closing_display' => $closingDisplay,
                        'carton_display'  => $cartonDisplay,
                        'cartons'         => $cartons,
                        'loose'           => $loose,
                        'average_price'   => $averagePrice,
                        'stock_value'     => $stockValue,
                        'status'          => $status,
                    ];
                }
            } else {
                // Product has no variants
                if ($variantKey && $variantKey !== 'all' && $variantKey !== '') {
                    continue;
                }

                if ($warehouseId && $warehouseId !== 'all') {
                    $balance = (float) $product->warehouseStocks->where('warehouse_id', $warehouseId)->sum('total_pieces');
                } elseif ($allowedWarehouseIds !== null) {
                    $balance = (float) $product->warehouseStocks->whereIn('warehouse_id', $allowedWarehouseIds)->sum('total_pieces');
                } else {
                    $balance = (float) $product->warehouseStocks->sum('total_pieces');
                }

                // Stock Availability Filter for Standard Products
                if (($stockAvailability === 'has_items' || $request->has_items == '1') && $balance <= 0) {
                    continue;
                }
                if ($stockAvailability === 'out_of_stock' && $balance > 0) {
                    continue;
                }

                [$purchased, $purchaseAmount] = $this->getPurchasedQtyAndNetAmount($product->id, ['from' => $dateFrom, 'to' => $dateTo], $warehouseId, $branchId);

                // Sold qty & amount
                $saleStatsQuery = DB::table('sale_items')
                    ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
                    ->where('sale_items.product_id', $product->id)
                    ->whereIn('sales.sale_status', ['posted', 'returned']);
                if ($branchId !== null) $saleStatsQuery->where('sales.branch_id', $branchId);
                if ($warehouseId && $warehouseId !== 'all') $saleStatsQuery->where('sale_items.warehouse_id', $warehouseId);
                if ($dateFrom) $saleStatsQuery->whereDate('sale_items.created_at', '>=', $dateFrom);
                if ($dateTo)   $saleStatsQuery->whereDate('sale_items.created_at', '<=', $dateTo);
                $saleStats = $saleStatsQuery->selectRaw('COALESCE(SUM(sale_items.total_pieces),0) as total_qty, COALESCE(SUM(sale_items.total),0) as total_amount')->first();

                $sold       = (float) $saleStats->total_qty;
                $saleAmount = (float) $saleStats->total_amount;

                // Include web sales if available
                try {
                    $webSalesQuery = DB::table('ecommerce_order_items as eoi')
                        ->join('ecommerce_orders as eo', 'eo.id', '=', 'eoi.ecommerce_order_id')
                        ->where('eoi.product_id', $product->id)
                        ->where('eo.is_stock_deducted', 1);

                    if ($warehouseId && $warehouseId !== 'all' && $warehouseId != 1) {
                        $webSalesQuery->whereRaw('1 = 0');
                    }
                    if ($dateFrom) $webSalesQuery->whereDate('eo.created_at', '>=', $dateFrom);
                    if ($dateTo)   $webSalesQuery->whereDate('eo.created_at', '<=', $dateTo);

                    $webStats = $webSalesQuery->selectRaw('COALESCE(SUM(eoi.quantity),0) as total_qty, COALESCE(SUM(eoi.total),0) as total_amount')->first();
                    if ($webStats) {
                        $sold       += (float) $webStats->total_qty;
                        $saleAmount += (float) $webStats->total_amount;
                    }
                } catch (\Exception $e) {}

                // Returned qty
                $retQuery = DB::table('stock_movements')
                    ->where('product_id', $product->id)
                    ->where('type', 'sale_return');
                if ($warehouseId && $warehouseId !== 'all') {
                    $retQuery->where('note', 'like', "%Warehouse #{$warehouseId}%");
                }
                if ($dateFrom) $retQuery->whereDate('created_at', '>=', $dateFrom);
                if ($dateTo)   $retQuery->whereDate('created_at', '<=', $dateTo);
                $returnedQty = (float) $retQuery->sum('qty');

                // Purchase Returned qty
                $pRetQuery = DB::table('purchase_return_items as pri')
                    ->join('purchase_returns as pr', 'pr.id', '=', 'pri.purchase_return_id')
                    ->where('pri.product_id', $product->id);
                if ($warehouseId && $warehouseId !== 'all') {
                    $pRetQuery->where('pr.warehouse_id', $warehouseId);
                }
                if ($dateFrom) $pRetQuery->whereDate('pr.created_at', '>=', $dateFrom);
                if ($dateTo)   $pRetQuery->whereDate('pr.created_at', '<=', $dateTo);
                $pReturned = (float) $pRetQuery->sum('pri.qty');

                // Stock Adjustments
                $adjQuery = DB::table('stock_movements')
                    ->where('product_id', $product->id)
                    ->where('type', 'adjustment')
                    ->where(function($q) {
                        $q->whereNull('ref_type')->orWhereNotIn('ref_type', ['INIT', 'OPENING_STOCK']);
                    });
                if ($warehouseId && $warehouseId !== 'all') {
                    $adjQuery->where('note', 'like', "%Warehouse #{$warehouseId}%");
                }
                if ($dateFrom) $adjQuery->whereDate('created_at', '>=', $dateFrom);
                if ($dateTo)   $adjQuery->whereDate('created_at', '<=', $dateTo);
                $adjustments = (float) $adjQuery->sum('qty');

                // Opening stock
                $initial = max(0, $balance - $purchased + $sold - $returnedQty + $pReturned - $adjustments);

                // Weighted Average Cost = (Gross TP - Own Margin + Purchase Tax + Adv Tax 0.1%)
                $effectiveInitPrice = $productPurchPrice > 0 ? $productPurchPrice : (float)($product->trade_price ?? 0);
                $initialAmount  = $initial * $effectiveInitPrice;
                $totalQtyIn     = $initial + $purchased;
                $totalAmountIn  = $initialAmount + $purchaseAmount;
                $averagePrice   = $totalQtyIn > 0 ? ($totalAmountIn / $totalQtyIn) : $effectiveInitPrice;

                $stockValue        = $balance > 0 ? ($balance * $averagePrice) : 0;
                $grandTotalValue  += $stockValue;
                $totalCurrentStock += $balance;
                $totalAdjustments  += $adjustments;
                $totalSoldAmount   += $saleAmount;

                // Cartons / Loose
                $ppb = (float) ($product->pieces_per_box ?? 1);
                if ($ppb <= 0) $ppb = 1;
                $isCartonMode = (in_array($product->size_mode, ['by_cartons', 'by_bandal']) || strtolower($unitName) === 'carton' || $ppb > 1);

                if ($isCartonMode && $ppb > 1) {
                    $ctnLbl = ($product->size_mode === 'by_bandal') ? 'Bndl' : 'Ctn';
                    $absBal  = abs($balance);
                    $cartons = (int) floor($absBal / $ppb);
                    $loose   = (int) round($absBal - ($cartons * $ppb));
                    $prefix  = ($balance < 0) ? '-' : '';
                    $totalPcsFormatted = number_format($balance, 0) . ' Pcs';

                    if ($cartons > 0 && $loose > 0) {
                        $formattedStock = "{$prefix}{$cartons} {$ctnLbl} / {$loose} Pcs ({$totalPcsFormatted})";
                        $closingDisplay = "<div class='fw-bold text-primary'>{$prefix}{$cartons} {$ctnLbl} / {$loose} Pcs</div><small class='text-muted' style='font-size:11px;'>({$totalPcsFormatted} &bull; {$ppb}/{$ctnLbl})</small>";
                        $cartonDisplay = "{$prefix}{$cartons} {$ctnLbl} + {$loose} Pcs <span class='text-muted small'>({$ppb} pcs/" . strtolower($ctnLbl) . ")</span>";
                    } elseif ($cartons > 0) {
                        $formattedStock = "{$prefix}{$cartons} {$ctnLbl} ({$totalPcsFormatted})";
                        $closingDisplay = "<div class='fw-bold text-primary'>{$prefix}{$cartons} {$ctnLbl}</div><small class='text-muted' style='font-size:11px;'>({$totalPcsFormatted} &bull; {$ppb}/{$ctnLbl})</small>";
                        $cartonDisplay = "{$prefix}{$cartons} {$ctnLbl} <span class='text-muted small'>({$ppb} pcs/" . strtolower($ctnLbl) . ")</span>";
                    } else {
                        $formattedStock = "{$prefix}0 {$ctnLbl} / {$loose} Pcs ({$totalPcsFormatted})";
                        $closingDisplay = "<div class='fw-bold text-primary'>{$prefix}0 {$ctnLbl} / {$loose} Pcs</div><small class='text-muted' style='font-size:11px;'>({$totalPcsFormatted} &bull; {$ppb}/{$ctnLbl})</small>";
                        $cartonDisplay = "{$prefix}{$loose} Pcs <span class='text-muted small'>(0 {$ctnLbl})</span>";
                    }
                } elseif ($ppb > 1 && $product->size_mode === 'by_size') {
                    $absBal  = abs($balance);
                    $cartons = (int) floor($absBal / $ppb);
                    $loose   = (int) round($absBal - ($cartons * $ppb));
                    $prefix  = ($balance < 0) ? '-' : '';
                    $formattedStock = ($loose > 0) ? "{$prefix}{$cartons} Box . {$loose} Pcs" : "{$prefix}{$cartons} Boxes";
                    $closingDisplay = "<div class='fw-bold text-primary'>{$formattedStock}</div><small class='text-muted' style='font-size:11px;'>({$balance} Pcs)</small>";
                    $cartonDisplay = ($loose > 0) ? "{$prefix}{$cartons} Box + {$loose} Pcs" : "{$prefix}{$cartons} Box";
                } else {
                    $cartons = '-';
                    $loose   = $balance;
                    $formattedStock = number_format($balance, (in_array($product->size_mode, ['by_kg','by_gm','by_ton','by_meter','by_feet']) ? 2 : 0)) . " {$unitName}";
                    $closingDisplay = "<div class='fw-bold text-primary'>{$formattedStock}</div>";
                    $cartonDisplay = '—';
                }

                // Stock Status Badge
                $status = 'healthy';
                $ppb = $product->pieces_per_box > 0 ? $product->pieces_per_box : 1;
                $minQ = $product->alert_quantity ?? (($product->alert_carton_quantity ?? 0) * $ppb);
                if ($balance <= 0) $status = 'out_of_stock';
                elseif ($minQ > 0 && $balance < $minQ) $status = 'low_stock';

                $rows[] = [
                    'id'              => $product->id,
                    'item_code'       => $product->item_code,
                    'item_name'       => $product->item_name,
                    'category_name'   => $product->category_relation->name ?? 'Standard',
                    'unit_name'       => $unitName,
                    'size_mode'       => $sizeMode,
                    'initial_stock'   => $initial,
                    'purchased'       => $purchased,
                    'purchase_amount' => $purchaseAmount,
                    'sold'            => $sold,
                    'sale_amount'     => $saleAmount,
                    'returned_qty'    => $returnedQty,
                    'purch_returned_qty' => $pReturned,
                    'adjustments'     => $adjustments,
                    'balance'         => $balance,
                    'formatted_stock' => $formattedStock,
                    'closing_display' => $closingDisplay,
                    'carton_display'  => $cartonDisplay,
                    'cartons'         => $cartons,
                    'loose'           => $loose,
                    'average_price'   => $averagePrice,
                    'stock_value'     => $stockValue,
                    'status'          => $status,
                ];
            }
        }

        return response()->json([
            'data'                  => $rows,
            'grand_total'           => round($grandTotalValue, 2),
            'total_current_stock'   => round($totalCurrentStock, 2),
            'total_adjustments_qty' => round($totalAdjustments, 2),
            'total_sold_amount'     => round($totalSoldAmount, 2),
            'total_count'           => count($rows),
        ]);
    }

    /**
     * AJAX endpoint to fetch variants for a specific product for filtering
     */
    public function getProductVariants(Request $request, $productId)
    {
        $product = Product::find($productId);
        if (!$product) {
            return response()->json(['success' => false, 'variants' => []]);
        }

        $variants = [];
        if ($product->color) {
            try {
                $decoded = is_string($product->color) ? json_decode($product->color, true) : $product->color;
                if (is_array($decoded) && count($decoded) > 0) {
                    foreach ($decoded as $v) {
                        $vName = $v['name'] ?? $product->item_name;
                        $vSize = $v['size'] ?? '-';
                        $vColor = $v['color'] ?? '-';
                        $vKey = trim($vName) . '|' . trim($vSize) . '|' . trim($vColor);
                        $vText = $vName . ' (' . $vSize . ' | ' . $vColor . ')';
                        if (!empty($v['barcode'])) {
                            $vText .= ' - [' . $v['barcode'] . ']';
                        }
                        $variants[] = [
                            'key'   => $vKey,
                            'name'  => $vName,
                            'size'  => $vSize,
                            'color' => $vColor,
                            'text'  => $vText,
                        ];
                    }
                }
            } catch (\Exception $e) {}
        }

        return response()->json([
            'success'      => true,
            'has_variants' => count($variants) > 0,
            'variants'     => $variants,
        ]);
    }

    /**
     * Batch-fetch History details (Warehouses, Batches, Movement Timeline) for Item Stock CSV Export
     */
    public function exportItemStockWithHistory(Request $request)
    {
        $productIds = array_values(array_filter(array_map('intval', (array) $request->input('product_ids', []))));
        if (empty($productIds)) {
            return response()->json([
                'ok' => true,
                'warehouses' => [],
                'batches' => [],
                'movements' => [],
            ]);
        }

        // 1. Warehouse Distribution
        $whRows = DB::table('warehouse_stocks as ws')
            ->leftJoin('warehouses as w', 'w.id', '=', 'ws.warehouse_id')
            ->whereIn('ws.product_id', $productIds)
            ->where('ws.total_pieces', '!=', 0)
            ->select('ws.product_id', DB::raw("COALESCE(w.warehouse_name, 'Main Stock') as warehouse_name"), 'ws.total_pieces')
            ->get()
            ->groupBy('product_id');

        // 2. Batches & Expiry
        $batchRows = collect();
        if (\Illuminate\Support\Facades\Schema::hasTable('product_batches')) {
            $batchRows = DB::table('product_batches as b')
                ->leftJoin('warehouses as w', 'w.id', '=', 'b.warehouse_id')
                ->whereIn('b.product_id', $productIds)
                ->select('b.product_id', 'b.batch_no', 'b.mfg_date', 'b.expiry_date', 'b.qty', DB::raw("COALESCE(w.warehouse_name, 'Main Stock') as warehouse_name"))
                ->orderBy('b.expiry_date', 'asc')
                ->get()
                ->groupBy('product_id');
        }

        // 3. Movement Timeline
        $movRows = DB::table('stock_movements')
            ->whereIn('product_id', $productIds)
            ->select('product_id', 'type', 'qty', 'ref_type', 'ref_id', 'note', 'created_at')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get()
            ->groupBy('product_id');

        return response()->json([
            'ok' => true,
            'warehouses' => $whRows,
            'batches' => $batchRows,
            'movements' => $movRows,
        ]);
    }

    /**
     * AJAX endpoint to fetch full stock history, batches, serials, warehouse breakdown & movements timeline for a product
     */
    public function fetchProductHistory(Request $request, $productId)
    {
        try {
            $product = Product::with(['unit', 'category_relation'])->findOrFail($productId);

            // 1. Batches
            $batches = [];
            if (\Illuminate\Support\Facades\Schema::hasTable('product_batches')) {
                try {
                    $batchesCollection = DB::table('product_batches as b')
                        ->leftJoin('warehouses as w', 'w.id', '=', 'b.warehouse_id')
                        ->where('b.product_id', $productId)
                        ->select(
                            'b.*',
                            DB::raw("COALESCE(w.warehouse_name, 'Main Stock') as warehouse_name")
                        )
                        ->orderBy('b.expiry_date', 'asc')
                        ->get();

                    $batchMap = [];
                    foreach ($batchesCollection as $b) {
                        $expDate = $b->expiry_date ?? null;
                        $mfgDate = $b->mfg_date ?? null;

                        // Fallback to sale_items if exp_date or mfg_date on batch is empty
                        if (empty($expDate) || empty($mfgDate)) {
                            $saleFallback = DB::table('sale_items')
                                ->where('product_id', $productId)
                                ->where(function($q) use ($b) {
                                    if (!empty($b->id)) $q->where('batch_id', $b->id);
                                    if (!empty($b->batch_no)) $q->orWhere('batch_no', $b->batch_no);
                                })
                                ->where(function($q) {
                                    $q->whereNotNull('exp_date')->orWhereNotNull('mfg_date');
                                })
                                ->select('exp_date', 'mfg_date')
                                ->first();

                            if ($saleFallback) {
                                if (empty($expDate) && !empty($saleFallback->exp_date)) {
                                    $expDate = $saleFallback->exp_date;
                                }
                                if (empty($mfgDate) && !empty($saleFallback->mfg_date)) {
                                    $mfgDate = $saleFallback->mfg_date;
                                }
                            }
                        }

                        $status = 'active';
                        if ($expDate) {
                            try {
                                $exp = \Carbon\Carbon::parse($expDate);
                                if ($exp->isPast()) {
                                    $status = 'expired';
                                } elseif ($exp->diffInDays(now()) <= 30) {
                                    $status = 'near_expiry';
                                }
                            } catch (\Exception $e) {}
                        }

                        $bKey = !empty($b->batch_no) ? $b->batch_no : ('BATCH-' . $b->id);
                        $batchMap[$bKey] = [
                            'id'             => $b->id ?? 0,
                            'batch_no'       => $b->batch_no ?? '-',
                            'variant_key'    => $b->variant_key ?? '-',
                            'warehouse_name' => $b->warehouse_name ?? 'Main Stock',
                            'mfg_date'       => !empty($mfgDate) ? date('d M Y', strtotime($mfgDate)) : '-',
                            'expiry_date'    => !empty($expDate) ? date('d M Y', strtotime($expDate)) : '-',
                            'qty'            => (float) ($b->qty ?? 0),
                            'cost_price'     => (float) ($b->cost_price ?? 0),
                            'remarks'        => $b->remarks ?? '-',
                            'status'         => $status,
                        ];
                    }

                    // Also check if sale_items has batch / expiry entries not in product_batches table
                    $saleBatches = DB::table('sale_items as si')
                        ->leftJoin('warehouses as w', 'w.id', '=', 'si.warehouse_id')
                        ->where('si.product_id', $productId)
                        ->where(function($q) {
                            $q->whereNotNull('si.batch_no')->orWhereNotNull('si.exp_date');
                        })
                        ->select(
                            'si.batch_no',
                            'si.mfg_date',
                            'si.exp_date',
                            'si.price',
                            DB::raw("COALESCE(w.warehouse_name, 'Main Stock') as warehouse_name"),
                            DB::raw("SUM(si.total_pieces) as qty")
                        )
                        ->groupBy('si.batch_no', 'si.mfg_date', 'si.exp_date', 'si.price', 'w.warehouse_name')
                        ->get();

                    foreach ($saleBatches as $sb) {
                        $bNo = !empty($sb->batch_no) ? $sb->batch_no : 'SALE-BATCH';
                        if (!isset($batchMap[$bNo])) {
                            $expDate = $sb->exp_date ?? null;
                            $mfgDate = $sb->mfg_date ?? null;
                            $status = 'active';
                            if ($expDate) {
                                try {
                                    $exp = \Carbon\Carbon::parse($expDate);
                                    if ($exp->isPast()) {
                                        $status = 'expired';
                                    } elseif ($exp->diffInDays(now()) <= 30) {
                                        $status = 'near_expiry';
                                    }
                                } catch (\Exception $e) {}
                            }
                            $batchMap[$bNo] = [
                                'id'             => 0,
                                'batch_no'       => $bNo,
                                'variant_key'    => '-',
                                'warehouse_name' => $sb->warehouse_name ?? 'Main Stock',
                                'mfg_date'       => !empty($mfgDate) ? date('d M Y', strtotime($mfgDate)) : '-',
                                'expiry_date'    => !empty($expDate) ? date('d M Y', strtotime($expDate)) : '-',
                                'qty'            => (float) ($sb->qty ?? 0),
                                'cost_price'     => (float) ($sb->price ?? 0),
                                'remarks'        => 'Sale Invoice Batch',
                                'status'         => $status,
                            ];
                        }
                    }

                    $batches = array_values($batchMap);

                } catch (\Exception $e) {
                    \Illuminate\Support\Facades\Log::error("Error fetching product batches: " . $e->getMessage());
                }
            }

            // 2. Serials
            $serials = [];
            if (\Illuminate\Support\Facades\Schema::hasTable('product_serials')) {
                try {
                    $serials = DB::table('product_serials as s')
                        ->leftJoin('warehouses as w', 'w.id', '=', 's.warehouse_id')
                        ->leftJoin('product_batches as b', 'b.id', '=', 's.batch_id')
                        ->where('s.product_id', $productId)
                        ->select(
                            's.*',
                            'b.batch_no',
                            'b.expiry_date',
                            'b.mfg_date',
                            DB::raw("COALESCE(w.warehouse_name, 'Main Stock') as warehouse_name")
                        )
                        ->orderBy('s.created_at', 'desc')
                        ->get()
                        ->map(function ($s) use ($productId) {
                            $expDate = $s->expiry_date ?? null;
                            if (empty($expDate) && !empty($s->batch_no)) {
                                $saleExp = DB::table('sale_items')
                                    ->where('product_id', $productId)
                                    ->where('batch_no', $s->batch_no)
                                    ->whereNotNull('exp_date')
                                    ->value('exp_date');
                                if ($saleExp) $expDate = $saleExp;
                            }

                            return [
                                'id'             => $s->id ?? 0,
                                'serial_number'  => $s->serial_number ?? '-',
                                'batch_no'       => $s->batch_no ?? '-',
                                'variant_key'    => $s->variant_key ?? '-',
                                'warehouse_name' => $s->warehouse_name ?? 'Main Stock',
                                'status'         => strtolower($s->status ?? 'available'),
                                'cost_price'     => (float) ($s->cost_price ?? 0),
                                'expiry_date'    => !empty($expDate) ? date('d M Y', strtotime($expDate)) : '-',
                                'remarks'        => $s->remarks ?? '-',
                                'created_at'     => !empty($s->created_at) ? date('d M Y h:i A', strtotime($s->created_at)) : '-',
                            ];
                        });
                } catch (\Exception $e) {
                    \Illuminate\Support\Facades\Log::error("Error fetching product serials: " . $e->getMessage());
                }
            }

            // 3. Warehouse Stocks Breakdown
            $ppb = (float) ($product->pieces_per_box ?? 1);
            if ($ppb <= 0) $ppb = 1;
            $unitName = $product->unit->name ?? 'Pcs';
            $isCartonMode = (in_array($product->size_mode, ['by_cartons', 'by_bandal']) || strtolower($unitName) === 'carton');
            $ctnLbl = ($product->size_mode === 'by_bandal') ? 'Bndl' : 'Ctn';

            $warehouseStocks = [];
            $totalStock = 0;
            if (\Illuminate\Support\Facades\Schema::hasTable('warehouse_stocks')) {
                try {
                    $warehouseStocks = DB::table('warehouse_stocks as ws')
                        ->leftJoin('warehouses as w', 'w.id', '=', 'ws.warehouse_id')
                        ->where('ws.product_id', $productId)
                        ->select(
                            'ws.*',
                            DB::raw("COALESCE(w.warehouse_name, 'Main Stock') as warehouse_name")
                        )
                        ->get()
                        ->map(function ($ws) use ($isCartonMode, $ppb, $ctnLbl) {
                            $totalPieces = (float) ($ws->total_pieces ?? $ws->quantity ?? 0);
                            $boxesQty   = (float) ($ws->boxes_quantity ?? $ws->quantity ?? 0);
                            if ($isCartonMode) {
                                $cartons = (int) floor($totalPieces / $ppb);
                                $loose   = (int) round($totalPieces - ($cartons * $ppb));
                                $formatted = ($loose > 0) ? "{$cartons} {$ctnLbl} + {$loose} Pcs" : "{$cartons} {$ctnLbl}";
                            } else {
                                $formatted = number_format($totalPieces, 2);
                            }

                            return [
                                'warehouse_name'  => $ws->warehouse_name ?? 'Main Stock',
                                'boxes_quantity'  => $boxesQty,
                                'total_pieces'    => $totalPieces,
                                'formatted_stock' => $formatted,
                                'remarks'         => $ws->remarks ?? '-',
                            ];
                        });

                    $totalStock = (float) DB::table('warehouse_stocks')
                        ->where('product_id', $productId)
                        ->selectRaw('COALESCE(SUM(COALESCE(total_pieces, quantity, 0)), 0) as total')
                        ->value('total');
                } catch (\Exception $e) {
                    \Illuminate\Support\Facades\Log::error("Error fetching warehouse stocks: " . $e->getMessage());
                }
            }

            // 4. Stock Movement Timeline
            $movements = [];
            try {
                $movements = DB::table('stock_movements')
                    ->where('product_id', $productId)
                    ->orderBy('created_at', 'desc')
                    ->get()
                    ->map(function ($m) {
                        $typeBadge = 'info';
                        $typeLabel = strtoupper($m->type ?? '');
                        if (($m->type ?? '') === 'in' || ($m->type ?? '') === 'assembly_in') {
                            $typeBadge = 'success';
                            $typeLabel = 'INWARD (+)';
                        } elseif (($m->type ?? '') === 'out' || ($m->type ?? '') === 'assembly_out') {
                            $typeBadge = 'danger';
                            $typeLabel = 'OUTWARD (-)';
                        } elseif (($m->type ?? '') === 'adjustment') {
                            $typeBadge = 'warning';
                            $typeLabel = 'ADJUSTMENT (' . (($m->qty ?? 0) >= 0 ? '+' : '') . ')';
                        } elseif (($m->type ?? '') === 'sale_return') {
                            $typeBadge = 'info';
                            $typeLabel = 'SALE RETURN (+)';
                        }

                        return [
                            'id'          => $m->id ?? 0,
                            'date'        => !empty($m->created_at) ? date('d M Y h:i A', strtotime($m->created_at)) : '-',
                            'type'        => $typeLabel,
                            'type_badge'  => $typeBadge,
                            'qty'         => (float) ($m->qty ?? 0),
                            'ref_type'    => $m->ref_type ?? 'GENERAL',
                            'note'        => $m->note ?? 'N/A',
                        ];
                    });
            } catch (\Exception $e) {
                \Illuminate\Support\Facades\Log::error("Error fetching stock movements: " . $e->getMessage());
            }

            // Calculate available serials count and non-serial stock
            $availableSerialsCount = collect($serials)->where('status', 'available')->count();
            $nonSerialStock = max(0, (float)$totalStock - $availableSerialsCount);

            return response()->json([
                'success'                 => true,
                'product_name'            => $product->item_name,
                'item_code'               => $product->item_code,
                'category_name'           => $product->category_relation->name ?? 'Standard',
                'unit_name'               => $unitName,
                'total_stock'             => (float) $totalStock,
                'available_serials_count' => $availableSerialsCount,
                'non_serial_stock'        => (float) $nonSerialStock,
                'batches'                 => $batches,
                'serials'                 => $serials,
                'warehouse_stocks'        => $warehouseStocks,
                'history'                 => $movements
            ]);

        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error("fetchProductHistory global exception: " . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'history' => []
            ], 500);
        }
    }

    public function profit_loss_report(Request $request)
    {
        $products = Product::orderBy('item_name')->get();
        $categories = Category::orderBy('name')->get();
        $custQuery = DB::table('customers')->orderBy('customer_name');
        if ($request->filled('province') && $request->province !== 'all') {
            $custQuery->where('province', $request->province);
        }
        if ($request->filled('city') && $request->city !== 'all') {
            $custQuery->where('city', $request->city);
        }
        if ($request->filled('area') && $request->area !== 'all') {
            $custQuery->where('area', $request->area);
        }
        $customers = $custQuery->get();

        return view('admin_panel.reporting.profit_loss_report', compact('products', 'categories', 'customers'));
    }

    public function fetchProfitLoss(Request $request)
    {
        $start = $request->filled('start_date') ? $request->start_date : null;
        $end = $request->filled('end_date') ? $request->end_date : null;

        // Default to current month if dates are not provided at all (initial load)
        if (!$request->has('start_date') && !$request->has('end_date')) {
            $start = now()->startOfMonth()->startOfDay()->toDateTimeString();
            $end = now()->endOfDay()->toDateTimeString();
        }

        if ($start) {
            $start = str_replace('T', ' ', $start);
            if (strlen($start) === 10) {
                $start .= ' 00:00:00';
            } elseif (strlen($start) === 16) {
                $start .= ':00';
            }
        }

        if ($end) {
            $end = str_replace('T', ' ', $end);
            if (strlen($end) === 10) {
                $end .= ' 23:59:59';
            } elseif (strlen($end) === 16) {
                $end .= ':59';
            }
        }

        $productId = $request->product_id;
        $categoryId = $request->category_id;
        $customerId = $request->customer_id;

        $productsQuery = Product::query();
        if ($productId && $productId !== 'all') {
            $productsQuery->where('id', $productId);
        } else {
            // Performance Optimization: Only load products that have sales, returns, or web orders in the date range
            $activeSaleProdIds = DB::table('sale_items')
                ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
                ->whereIn('sales.sale_status', ['posted', 'returned'])
                ->when($start && $end, fn($q) => $q->whereBetween('sales.created_at', [$start, $end]))
                ->when($start && !$end, fn($q) => $q->where('sales.created_at', '>=', $start))
                ->when(!$start && $end, fn($q) => $q->where('sales.created_at', '<=', $end))
                ->when($customerId && $customerId !== 'all', fn($q) => $q->where('sales.customer_id', $customerId))
                ->pluck('sale_items.product_id')->filter()->unique()->toArray();

            $activeRetProdIds = DB::table('sale_return_items as sri')
                ->join('sale_returns as sr', 'sr.id', '=', 'sri.sale_return_id')
                ->when($start && $end, fn($q) => $q->whereBetween('sr.created_at', [$start, $end]))
                ->when($start && !$end, fn($q) => $q->where('sr.created_at', '>=', $start))
                ->when(!$start && $end, fn($q) => $q->where('sr.created_at', '<=', $end))
                ->when($customerId && $customerId !== 'all', fn($q) => $q->where('sr.customer_id', $customerId))
                ->pluck('sri.product_id')->filter()->unique()->toArray();

            $activeWebProdIds = [];
            if (\Illuminate\Support\Facades\Schema::hasTable('ecommerce_orders') && \Illuminate\Support\Facades\Schema::hasTable('ecommerce_order_items')) {
                $activeWebProdIds = DB::table('ecommerce_order_items as eoi')
                    ->join('ecommerce_orders as eo', 'eo.id', '=', 'eoi.ecommerce_order_id')
                    ->where('eo.is_stock_deducted', 1)
                    ->when($start && $end, fn($q) => $q->whereBetween('eo.created_at', [$start, $end]))
                    ->when($start && !$end, fn($q) => $q->where('eo.created_at', '>=', $start))
                    ->when(!$start && $end, fn($q) => $q->where('eo.created_at', '<=', $end))
                    ->pluck('eoi.product_id')->filter()->unique()->toArray();
            }

            $relevantProductIds = array_unique(array_merge($activeSaleProdIds, $activeRetProdIds, $activeWebProdIds));
            if (empty($relevantProductIds)) {
                $productsQuery->whereRaw('1 = 0');
            } else {
                $productsQuery->whereIn('id', $relevantProductIds);
            }
        }
        if ($categoryId && $categoryId !== 'all') {
            $productsQuery->where('category_id', $categoryId);
        }
        
        $products = $productsQuery->get();
        $productStats = [];
        $totalGrossProfit = 0;
        $totalRevenue = 0;
        $totalCogs = 0;
        $avgPriceMap = [];

        foreach ($products as $product) {
            // Determine default purchase price per piece
            $productPurchPrice = 0;
            if ($product->size_mode === 'by_size') {
                $m2PerPiece = (float) ($product->pieces_per_m2 ?? 0);
                $purchPerM2 = (float) ($product->purchase_price_per_m2 ?? 0);
                $productPurchPrice = $m2PerPiece * $purchPerM2;
            } else {
                $productPurchPrice = (float) ($product->purchase_price_per_piece ?? 0);
            }

            // Calculate overall product average price (for fallback)
            $initial = (float) DB::table('stock_movements')
                ->where('product_id', $product->id)
                ->whereIn('ref_type', ['INIT', 'OPENING_STOCK'])
                ->sum('qty');

            [$purchased, $purchaseAmount] = $this->getPurchasedQtyAndNetAmount($product->id);

            $initialAmount = $initial * $productPurchPrice;
            $totalQtyIn = $initial + $purchased;
            $totalAmountIn = $initialAmount + $purchaseAmount;
            $averagePrice = $totalQtyIn > 0 ? ($totalAmountIn / $totalQtyIn) : $productPurchPrice;
            $avgPriceMap[$product->id] = $averagePrice;

            // Check if product has variants
            $parsedVariants = [];
            if ($product->color) {
                try {
                    $decoded = json_decode($product->color, true);
                    if (is_array($decoded) && count($decoded) > 0 && isset($decoded[0]['name'])) {
                        $parsedVariants = $decoded;
                    }
                } catch (\Exception $e) {}
            }

            if (count($parsedVariants) > 0) {
                // Fetch all sales and returns for this product to distribute
                $saleQuery = DB::table('sale_items')
                    ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
                    ->where('sale_items.product_id', $product->id)
                    ->whereIn('sales.sale_status', ['posted', 'returned']);
                
                if ($start && $end) {
                    $saleQuery->whereBetween('sales.created_at', [$start, $end]);
                } elseif ($start) {
                    $saleQuery->where('sales.created_at', '>=', $start);
                } elseif ($end) {
                    $saleQuery->where('sales.created_at', '<=', $end);
                }
                if ($customerId && $customerId !== 'all') {
                    $saleQuery->where('sales.customer_id', $customerId);
                }

                $salesList = $saleQuery->select(
                    'sale_items.total_pieces',
                    'sale_items.qty',
                    'sale_items.total',
                    'sale_items.color',
                    'sales.total_extradiscount',
                    'sales.total_bill_amount'
                )->get();

                // Fetch confirmed web sales
                if (\Illuminate\Support\Facades\Schema::hasTable('ecommerce_orders') && \Illuminate\Support\Facades\Schema::hasTable('ecommerce_order_items')) {
                    $webSalesQuery = DB::table('ecommerce_order_items as eoi')
                        ->join('ecommerce_orders as eo', 'eo.id', '=', 'eoi.ecommerce_order_id')
                        ->where('eoi.product_id', $product->id)
                        ->where('eo.is_stock_deducted', 1);

                    if ($start && $end) {
                        $webSalesQuery->whereBetween('eo.created_at', [$start, $end]);
                    } elseif ($start) {
                        $webSalesQuery->where('eo.created_at', '>=', $start);
                    } elseif ($end) {
                        $webSalesQuery->where('eo.created_at', '<=', $end);
                    }
                    if ($customerId && $customerId !== 'all') {
                        $webSalesQuery->whereRaw('1 = 0');
                    }

                    $webSalesList = $webSalesQuery->select(
                        'eoi.quantity as total_pieces',
                        'eoi.quantity as qty',
                        'eoi.total',
                        'eoi.color',
                        'eoi.size',
                        'eo.discount as total_extradiscount',
                        'eo.subtotal as total_bill_amount'
                    )->get();

                    $salesListArray = $salesList->toArray();
                    foreach ($webSalesList as $wItem) {
                        $salesListArray[] = (object) [
                            'total_pieces' => $wItem->total_pieces,
                            'qty' => $wItem->qty,
                            'total' => $wItem->total,
                            'total_extradiscount' => $wItem->total_extradiscount,
                            'total_bill_amount' => $wItem->total_bill_amount,
                            'color' => json_encode([
                                'color' => $wItem->color ?: '-',
                                'size' => $wItem->size ?: '-'
                            ])
                        ];
                    }
                    $salesList = collect($salesListArray);
                }

                $returnQuery = DB::table('sale_return_items as sri')
                    ->join('sale_returns as sr', 'sr.id', '=', 'sri.sale_return_id')
                    ->where('sri.product_id', $product->id);
                
                if ($start && $end) {
                    $returnQuery->whereBetween('sr.created_at', [$start, $end]);
                } elseif ($start) {
                    $returnQuery->where('sr.created_at', '>=', $start);
                } elseif ($end) {
                    $returnQuery->where('sr.created_at', '<=', $end);
                }
                if ($customerId && $customerId !== 'all') {
                    $returnQuery->where('sr.customer_id', $customerId);
                }
                $returnsList = $returnQuery->select('sri.qty', 'sri.color', 'sr.sale_id', 'sri.line_total')
                    ->get();

                $saleIds = $returnsList->pluck('sale_id')->unique()->toArray();
                $saleItemsMap = [];
                if (!empty($saleIds)) {
                    $siList = DB::table('sale_items')
                        ->whereIn('sale_id', $saleIds)
                        ->where('product_id', $product->id)
                        ->select('sale_id', 'color')
                        ->get();
                    foreach ($siList as $si) {
                        $saleItemsMap[$si->sale_id][] = $si->color;
                    }
                }

                foreach ($parsedVariants as $v) {
                    $vName = $v['name'] ?? $product->item_name;
                    $vSize = $v['size'] ?? '-';
                    $vColor = $v['color'] ?? '-';
                    $vUnit = $v['unit'] ?? ($product->unit->name ?? 'Pcs');
                    $vConv = (float)($v['conv_factor'] ?? 1);
                    $isBase = (int)($v['is_base_variant'] ?? 0);
                    $ppb = (float)($product->pieces_per_box ?? 1);
                    if ($ppb <= 0) $ppb = 1;

                    // Determine Unit Badge
                    $unitBadge = '';
                    if (in_array($product->size_mode, ['by_cartons', 'by_bandal'])) {
                        $cartonPpb = $vConv > 1 ? $vConv : $ppb;
                        $cartonLbl = ($product->size_mode === 'by_bandal') ? 'Bundal' : 'Carton';
                        $unitBadge = "{$cartonLbl} ({$cartonPpb} pcs/" . strtolower($cartonLbl) . ")";
                    } elseif ($product->size_mode === 'by_kg') {
                        if ($isBase == 1 || $vConv == 1) {
                            $unitBadge = "Kg (Base)";
                        } else {
                            $gm = (int) round($vConv * 1000);
                            $unitBadge = "Kg / Pcs ({$gm}g)";
                        }
                    } elseif ($product->size_mode === 'by_gm') {
                        $unitBadge = "Gm";
                    } elseif ($product->size_mode === 'by_meter') {
                        $unitBadge = "Meter";
                    } elseif ($product->size_mode === 'by_feet') {
                        $unitBadge = "Ft";
                    } elseif ($product->size_mode === 'by_size') {
                        $unitBadge = "M²";
                    } else {
                        $unitBadge = "Pcs";
                    }

                    $soldQty = 0;
                    $soldQtyPieces = 0;
                    $soldAmount = 0;
                    foreach ($salesList as $sItem) {
                        if ($this->matchSaleItemToVariant($sItem, $v)) {
                            $itemQty = (float) $sItem->qty;
                            $itemPieces = (float) ($sItem->total_pieces > 0 ? $sItem->total_pieces : $sItem->qty);
                            $soldQty += $itemQty;
                            $soldQtyPieces += $itemPieces;
                            
                            $itemNet = (float) $sItem->total;
                            if ($sItem->total_bill_amount > 0 && $sItem->total_extradiscount > 0) {
                                $proportion = $itemNet / (float) $sItem->total_bill_amount;
                                $itemNet -= ($sItem->total_extradiscount * $proportion);
                            }
                            $soldAmount += $itemNet;
                        }
                    }

                    $returnedQtyPieces = 0;
                    $returnedAmount = 0;
                    foreach ($returnsList as $rItem) {
                        $rColor = $rItem->color;
                        if (empty($rColor)) {
                            $saleColors = $saleItemsMap[$rItem->sale_id] ?? [];
                            $rColor = !empty($saleColors) ? $saleColors[0] : '';
                        }
                        $rItemCopy = (object)[
                            'qty' => $rItem->qty,
                            'color' => $rColor
                        ];
                        if ($this->matchSaleItemToVariant($rItemCopy, $v)) {
                            $retQty = (float) $rItem->qty;
                            $returnedQtyPieces += $retQty;
                            $returnedAmount += (float) $rItem->line_total;
                        }
                    }

                    $vAveragePrice = (float) ($v['purch_price'] ?? 0);
                    if ($vAveragePrice <= 0) {
                        $vAveragePrice = (float) ($productPurchPrice > 0 ? $productPurchPrice : $averagePrice);
                    }

                    $netSoldAmount = $soldAmount - $returnedAmount;
                    $netQtyPieces = $soldQtyPieces - $returnedQtyPieces;
                    $costOfGoodsSold = $netQtyPieces * $vAveragePrice;
                    $grossProfit = $netSoldAmount - $costOfGoodsSold;

                    if ($soldQtyPieces > 0 || $soldQty > 0 || $returnedQtyPieces > 0) {
                        // Format Sold Qty Display
                        if (in_array($product->size_mode, ['by_cartons', 'by_bandal'])) {
                            $cartonPpb = $vConv > 1 ? $vConv : $ppb;
                            $ctnLbl = ($product->size_mode === 'by_bandal') ? 'Bndl' : 'Ctn';
                            $cartonFull = ($product->size_mode === 'by_bandal') ? 'Bundal' : 'Carton';
                            $cartonFulls = ($product->size_mode === 'by_bandal') ? 'Bundals' : 'Cartons';
                            $soldBoxes = (int) floor($soldQtyPieces / $cartonPpb);
                            $soldLoose = (int) round($soldQtyPieces - ($soldBoxes * $cartonPpb));
                            if ($soldBoxes > 0 && $soldLoose > 0) {
                                $soldQtyDisplay = "{$soldBoxes} {$ctnLbl} . {$soldLoose} Pcs";
                            } elseif ($soldBoxes > 0) {
                                $soldQtyDisplay = ($soldBoxes == 1) ? "1 {$cartonFull}" : "{$soldBoxes} {$cartonFulls}";
                            } else {
                                $soldQtyDisplay = "{$soldQtyPieces} Pcs";
                            }

                            $retBoxes = (int) floor($returnedQtyPieces / $cartonPpb);
                            $retLoose = (int) round($returnedQtyPieces - ($retBoxes * $cartonPpb));
                            if ($retBoxes > 0 && $retLoose > 0) {
                                $retQtyDisplay = "{$retBoxes} {$ctnLbl} . {$retLoose} Pcs";
                            } elseif ($retBoxes > 0) {
                                $retQtyDisplay = ($retBoxes == 1) ? "1 {$cartonFull}" : "{$retBoxes} {$cartonFulls}";
                            } else {
                                $retQtyDisplay = ($returnedQtyPieces > 0) ? "{$returnedQtyPieces} Pcs" : "0";
                            }
                        } elseif ($product->size_mode === 'by_kg') {
                            if ($isBase == 1 || $vConv == 1) {
                                $soldQtyDisplay = number_format($soldQty, 2) . " Kg";
                                $retQtyDisplay = ($returnedQtyPieces > 0) ? (number_format($returnedQtyPieces, 2) . " Kg") : "0";
                            } else {
                                $soldQtyDisplay = ((int)$soldQtyPieces) . " Pcs";
                                $retQtyDisplay = ($returnedQtyPieces > 0) ? (((int)$returnedQtyPieces) . " Pcs") : "0";
                            }
                        } elseif (in_array($product->size_mode, ['by_meter', 'by_feet', 'by_gm'])) {
                            $uom = match($product->size_mode) {
                                'by_meter' => 'Mtr',
                                'by_feet' => 'Ft',
                                'by_gm' => 'Gm',
                                default => 'Pcs'
                            };
                            $soldQtyDisplay = number_format($soldQty, 2) . " {$uom}";
                            $retQtyDisplay = ($returnedQtyPieces > 0) ? (number_format($returnedQtyPieces, 2) . " {$uom}") : "0";
                        } else {
                            $soldQtyDisplay = ((int)$soldQtyPieces) . " Pcs";
                            $retQtyDisplay = ($returnedQtyPieces > 0) ? (((int)$returnedQtyPieces) . " Pcs") : "0";
                        }

                        // Format Item Display Name
                        $displayName = $vName;
                        $extras = [];
                        if ($vSize !== '-' && !empty($vSize)) $extras[] = $vSize;
                        if ($vColor !== '-' && !empty($vColor)) $extras[] = $vColor;
                        if ($product->size_mode === 'by_kg' && $isBase != 1 && $vConv > 0 && $vConv != 1) {
                            $gm = (int) round($vConv * 1000);
                            $extras[] = "{$gm}g";
                        }
                        if (!empty($extras)) {
                            $displayName .= ' (' . implode(' | ', $extras) . ')';
                        }

                        $productStats[] = [
                            'item_code' => $product->item_code,
                            'item_name' => $displayName,
                            'unit_badge' => $unitBadge,
                            'sold_qty' => $soldQtyDisplay,
                            'returned_qty' => $retQtyDisplay,
                            'revenue' => $netSoldAmount,
                            'avg_cost' => $vAveragePrice,
                            'cogs' => $costOfGoodsSold,
                            'profit' => $grossProfit
                        ];
                        $totalGrossProfit += $grossProfit;
                        $totalRevenue += $netSoldAmount;
                        $totalCogs += $costOfGoodsSold;
                    }
                }
            } else {
                // Product has no variants: original logic
                $saleQuery = DB::table('sale_items')
                    ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
                    ->where('sale_items.product_id', $product->id)
                    ->whereIn('sales.sale_status', ['posted', 'returned']);
                
                if ($start && $end) {
                    $saleQuery->whereBetween('sales.created_at', [$start, $end]);
                } elseif ($start) {
                    $saleQuery->where('sales.created_at', '>=', $start);
                } elseif ($end) {
                    $saleQuery->where('sales.created_at', '<=', $end);
                }

                if ($customerId && $customerId !== 'all') {
                    $saleQuery->where('sales.customer_id', $customerId);
                }

                $salesList = $saleQuery->select(
                    'sale_items.total_pieces',
                    'sale_items.qty',
                    'sale_items.total',
                    'sales.total_extradiscount',
                    'sales.total_bill_amount'
                )->get();

                $soldQty = 0;
                $soldQtyPieces = 0;
                $soldAmount = 0;
                foreach ($salesList as $sItem) {
                    $itemQty = (float) $sItem->qty;
                    $itemPieces = (float) ($sItem->total_pieces > 0 ? $sItem->total_pieces : $sItem->qty);
                    $soldQty += $itemQty;
                    $soldQtyPieces += $itemPieces;
                    
                    $itemNet = (float) $sItem->total;
                    if ($sItem->total_bill_amount > 0 && $sItem->total_extradiscount > 0) {
                        $proportion = $itemNet / (float) $sItem->total_bill_amount;
                        $itemNet -= ($sItem->total_extradiscount * $proportion);
                    }
                    $soldAmount += $itemNet;
                }
                
                $returnQuery = DB::table('sale_return_items as sri')
                    ->join('sale_returns as sr', 'sr.id', '=', 'sri.sale_return_id')
                    ->where('sri.product_id', $product->id);
                
                if ($start && $end) {
                    $returnQuery->whereBetween('sr.created_at', [$start, $end]);
                } elseif ($start) {
                    $returnQuery->where('sr.created_at', '>=', $start);
                } elseif ($end) {
                    $returnQuery->where('sr.created_at', '<=', $end);
                }
                if ($customerId && $customerId !== 'all') {
                    $returnQuery->where('sr.customer_id', $customerId);
                }
                $returnsList = $returnQuery->select('sri.qty', 'sri.line_total')->get();

                $returnedQtyPieces = 0;
                $returnedAmount = 0;
                foreach ($returnsList as $rItem) {
                    $returnedQtyPieces += (float) $rItem->qty;
                    $returnedAmount += (float) $rItem->line_total;
                }

                if ($averagePrice <= 0) {
                    $averagePrice = (float) ($product->purchase_price_per_piece ?: ($productPurchPrice ?: 0));
                }

                $netSoldAmount = $soldAmount - $returnedAmount;
                $netQtyPieces = $soldQtyPieces - $returnedQtyPieces;
                $costOfGoodsSold = $netQtyPieces * $averagePrice;
                $grossProfit = $netSoldAmount - $costOfGoodsSold;

                if ($soldQtyPieces > 0 || $soldQty > 0 || $returnedQtyPieces > 0) {
                    $ppb = (float)($product->pieces_per_box ?? 1);
                    if ($ppb <= 0) $ppb = 1;

                    // Determine Unit Badge
                    $unitBadge = '';
                    if (in_array($product->size_mode, ['by_cartons', 'by_bandal'])) {
                        $cartonLbl = ($product->size_mode === 'by_bandal') ? 'Bundal' : 'Carton';
                        $unitBadge = "{$cartonLbl} ({$ppb} pcs/" . strtolower($cartonLbl) . ")";
                    } elseif ($product->size_mode === 'by_kg') {
                        $unitBadge = "Kg";
                    } elseif ($product->size_mode === 'by_gm') {
                        $unitBadge = "Gm";
                    } elseif ($product->size_mode === 'by_meter') {
                        $unitBadge = "Meter";
                    } elseif ($product->size_mode === 'by_feet') {
                        $unitBadge = "Ft";
                    } elseif ($product->size_mode === 'by_size') {
                        $unitBadge = "M²";
                    } else {
                        $unitBadge = "Pcs";
                    }

                    // Format Sold / Returned Qty
                    if (in_array($product->size_mode, ['by_cartons', 'by_bandal'])) {
                        $ctnLbl = ($product->size_mode === 'by_bandal') ? 'Bndl' : 'Ctn';
                        $cartonFull = ($product->size_mode === 'by_bandal') ? 'Bundal' : 'Carton';
                        $cartonFulls = ($product->size_mode === 'by_bandal') ? 'Bundals' : 'Cartons';
                        $soldBoxes = (int) floor($soldQtyPieces / $ppb);
                        $soldLoose = (int) round($soldQtyPieces - ($soldBoxes * $ppb));
                        if ($soldBoxes > 0 && $soldLoose > 0) {
                            $soldQtyDisplay = "{$soldBoxes} {$ctnLbl} . {$soldLoose} Pcs";
                        } elseif ($soldBoxes > 0) {
                            $soldQtyDisplay = ($soldBoxes == 1) ? "1 {$cartonFull}" : "{$soldBoxes} {$cartonFulls}";
                        } else {
                            $soldQtyDisplay = "{$soldQtyPieces} Pcs";
                        }

                        $retBoxes = (int) floor($returnedQtyPieces / $ppb);
                        $retLoose = (int) round($returnedQtyPieces - ($retBoxes * $ppb));
                        if ($retBoxes > 0 && $retLoose > 0) {
                            $retQtyDisplay = "{$retBoxes} {$ctnLbl} . {$retLoose} Pcs";
                        } elseif ($retBoxes > 0) {
                            $retQtyDisplay = ($retBoxes == 1) ? "1 {$cartonFull}" : "{$retBoxes} {$cartonFulls}";
                        } else {
                            $retQtyDisplay = ($returnedQtyPieces > 0) ? "{$returnedQtyPieces} Pcs" : "0";
                        }
                    } elseif ($product->size_mode === 'by_kg') {
                        $soldQtyDisplay = number_format($soldQty, 2) . " Kg";
                        $retQtyDisplay = ($returnedQtyPieces > 0) ? (number_format($returnedQtyPieces, 2) . " Kg") : "0";
                    } elseif (in_array($product->size_mode, ['by_meter', 'by_feet', 'by_gm'])) {
                        $uom = match($product->size_mode) {
                            'by_meter' => 'Mtr',
                            'by_feet' => 'Ft',
                            'by_gm' => 'Gm',
                            default => 'Pcs'
                        };
                        $soldQtyDisplay = number_format($soldQty, 2) . " {$uom}";
                        $retQtyDisplay = ($returnedQtyPieces > 0) ? (number_format($returnedQtyPieces, 2) . " {$uom}") : "0";
                    } else {
                        $soldQtyDisplay = ((int)$soldQtyPieces) . " Pcs";
                        $retQtyDisplay = ($returnedQtyPieces > 0) ? (((int)$returnedQtyPieces) . " Pcs") : "0";
                    }

                    $productStats[] = [
                        'item_code' => $product->item_code,
                        'item_name' => $product->item_name,
                        'unit_badge' => $unitBadge,
                        'sold_qty' => $soldQtyDisplay,
                        'returned_qty' => $retQtyDisplay,
                        'revenue' => $netSoldAmount,
                        'avg_cost' => $averagePrice,
                        'cogs' => $costOfGoodsSold,
                        'profit' => $grossProfit
                    ];
                    $totalGrossProfit += $grossProfit;
                    $totalRevenue += $netSoldAmount;
                    $totalCogs += $costOfGoodsSold;
                }
            }
        }

        // 2b. Manual Products P&L
        $manualSaleQuery = DB::table('sale_items')
            ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->where('sale_items.is_manual', 1)
            ->whereIn('sales.sale_status', ['posted', 'returned']);

        if ($start && $end) {
            $manualSaleQuery->whereBetween('sales.created_at', [$start, $end]);
        } elseif ($start) {
            $manualSaleQuery->where('sales.created_at', '>=', $start);
        } elseif ($end) {
            $manualSaleQuery->where('sales.created_at', '<=', $end);
        }
        if ($customerId && $customerId !== 'all') {
            $manualSaleQuery->where('sales.customer_id', $customerId);
        }

        $manualSalesList = $manualSaleQuery->select(
            'sale_items.product_name',
            'sale_items.total_pieces',
            'sale_items.qty',
            'sale_items.total',
            'sale_items.purchase_price',
            'sales.total_extradiscount',
            'sales.total_bill_amount'
        )->get();

        if ($manualSalesList->isNotEmpty()) {
            $manualGrouped = $manualSalesList->groupBy('product_name');

            foreach ($manualGrouped as $mName => $mItems) {
                $soldQty = 0;
                $soldQtyPieces = 0;
                $soldAmount = 0;
                $cogs = 0;

                foreach ($mItems as $sItem) {
                    $soldQty += (float) $sItem->qty;
                    $soldQtyPieces += (float) $sItem->total_pieces;
                    $cogs += ((float) $sItem->total_pieces) * ((float) $sItem->purchase_price);

                    $itemNet = (float) $sItem->total;
                    if ($sItem->total_bill_amount > 0 && $sItem->total_extradiscount > 0) {
                        $proportion = $itemNet / (float) $sItem->total_bill_amount;
                        $itemNet -= ($sItem->total_extradiscount * $proportion);
                    }
                    $soldAmount += $itemNet;
                }

                $manualRetQuery = DB::table('sale_return_items')
                    ->join('sale_returns', 'sale_returns.id', '=', 'sale_return_items.sale_return_id')
                    ->where('sale_return_items.is_manual', 1)
                    ->where('sale_return_items.product_name', $mName);

                if ($start && $end) {
                    $manualRetQuery->whereBetween('sale_returns.created_at', [$start, $end]);
                } elseif ($start) {
                    $manualRetQuery->where('sale_returns.created_at', '>=', $start);
                } elseif ($end) {
                    $manualRetQuery->where('sale_returns.created_at', '<=', $end);
                }
                if ($customerId && $customerId !== 'all') {
                    $manualRetQuery->where('sale_returns.customer_id', $customerId);
                }

                $manualReturns = $manualRetQuery->select(
                    'sale_return_items.qty',
                    'sale_return_items.line_total',
                    'sale_return_items.purchase_price'
                )->get();

                $returnedQtyPieces = 0;
                foreach ($manualReturns as $mr) {
                    $returnedQtyPieces += (float) $mr->qty;
                    $soldAmount -= (float) $mr->line_total;
                    $cogs -= ((float) $mr->qty) * ((float) $mr->purchase_price);
                }

                $grossProfit = $soldAmount - $cogs;
                $averageCost = $soldQtyPieces > 0 ? ($cogs / $soldQtyPieces) : 0;

                if ($soldQty > 0 || $returnedQtyPieces > 0) {
                     $productStats[] = [
                        'item_code' => 'MANUAL',
                        'item_name' => $mName ? $mName . ' (Manual)' : 'Manual Product',
                        'sold_qty' => $soldQty,
                        'returned_qty' => $returnedQtyPieces,
                        'revenue' => $soldAmount,
                        'avg_cost' => $averageCost,
                        'cogs' => $cogs,
                        'profit' => $grossProfit
                    ];
                    $totalGrossProfit += $grossProfit;
                    $totalRevenue += $soldAmount;
                    $totalCogs += $cogs;
                }
            }
        }

        // 3. Calculate Expenses
        $expenseQueryV1 = DB::table('expense_vouchers');
        $expenseQueryV2 = DB::table('voucher_masters')->where('voucher_type', 'expense');

        if ($start && $end) {
            $startDateOnly = substr($start, 0, 10);
            $endDateOnly = substr($end, 0, 10);
            $expenseQueryV1->whereBetween('entry_date', [$startDateOnly, $endDateOnly]);
            $expenseQueryV2->whereBetween('date', [$startDateOnly, $endDateOnly]);
        } elseif ($start) {
            $startDateOnly = substr($start, 0, 10);
            $expenseQueryV1->where('entry_date', '>=', $startDateOnly);
            $expenseQueryV2->where('date', '>=', $startDateOnly);
        } elseif ($end) {
            $endDateOnly = substr($end, 0, 10);
            $expenseQueryV1->where('entry_date', '<=', $endDateOnly);
            $expenseQueryV2->where('date', '<=', $endDateOnly);
        }

        $totalExpenses = (float) $expenseQueryV1->sum('total_amount') + (float) $expenseQueryV2->sum('total_amount');

        // 4. Top 10 Customers by Profit
        $activeCustomerIds = DB::table('sales')
            ->whereIn('sale_status', ['posted', 'returned'])
            ->when($start && $end, fn($q) => $q->whereBetween('created_at', [$start, $end]))
            ->when($start && !$end, fn($q) => $q->where('created_at', '>=', $start))
            ->when(!$start && $end, fn($q) => $q->where('created_at', '<=', $end))
            ->whereNotNull('customer_id')
            ->distinct()
            ->pluck('customer_id')
            ->toArray();

        $allCustomers = !empty($activeCustomerIds) ? DB::table('customers')->whereIn('id', $activeCustomerIds)->get() : collect();
        $customerProfits = [];

        $balanceService = app(\App\Services\BalanceService::class);
        foreach ($allCustomers as $customer) {
            $custSaleQuery = DB::table('sale_items')
                ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
                ->where('sales.customer_id', $customer->id)
                ->whereIn('sales.sale_status', ['posted', 'returned']);

            if ($start && $end) {
                $custSaleQuery->whereBetween('sales.created_at', [$start, $end]);
            } elseif ($start) {
                $custSaleQuery->where('sales.created_at', '>=', $start);
            } elseif ($end) {
                $custSaleQuery->where('sales.created_at', '<=', $end);
            }

            $custSaleItems = $custSaleQuery->select(
                'sale_items.product_id', 
                'sale_items.is_manual',
                'sale_items.purchase_price',
                'sale_items.color',
                'sale_items.total_pieces',
                'sale_items.total',
                'sales.total_extradiscount',
                'sales.total_bill_amount'
            )->get();

            $custRevenue = 0;
            $custCogs = 0;

            foreach ($custSaleItems as $item) {
                $avgPrice = 0;
                
                if ($item->is_manual) {
                    $avgPrice = (float) $item->purchase_price;
                } else {
                    $product = $products->firstWhere('id', $item->product_id);
                    if ($product) {
                        $itemColor = $item->color;
                        $itemVariant = null;
                        if (!empty($itemColor)) {
                            $b64Decoded = base64_decode($itemColor, true);
                            if ($b64Decoded !== false) {
                                $itemVariant = json_decode($b64Decoded, true);
                            }
                            if (empty($itemVariant)) {
                                $itemVariant = json_decode($itemColor, true);
                            }
                        }

                        if (is_array($itemVariant) && isset($itemVariant['color'])) {
                            $vColor = strtolower(trim($itemVariant['color'] ?? '-'));
                            $vSize = strtolower(trim($itemVariant['size'] ?? '-'));
                            if ($vColor === '') $vColor = '-';
                            if ($vSize === '') $vSize = '-';

                            $decoded = json_decode($product->color, true);
                            if (is_array($decoded)) {
                                foreach ($decoded as $v) {
                                    $vC = strtolower(trim($v['color'] ?? '-'));
                                    $vS = strtolower(trim($v['size'] ?? '-'));
                                    if ($vC === '') $vC = '-';
                                    if ($vS === '') $vS = '-';

                                    if ($vC === $vColor && $vS === $vSize) {
                                        $avgPrice = (float) ($v['purch_price'] ?? 0);
                                        break;
                                    }
                                }
                            }
                        }

                        if ($avgPrice <= 0) {
                            $avgPrice = $avgPriceMap[$item->product_id] ?? 0;
                        }
                    }
                }

                $itemNet = (float) $item->total;
                if ($item->total_bill_amount > 0 && $item->total_extradiscount > 0) {
                    $proportion = $itemNet / (float) $item->total_bill_amount;
                    $itemNet -= ($item->total_extradiscount * $proportion);
                }

                $custRevenue += $itemNet;
                $custCogs += (float) ($item->total_pieces ?? 0) * $avgPrice;
            }

            // Deduct customer returns
            $custRetQuery = DB::table('sale_return_items')
                ->join('sale_returns', 'sale_returns.id', '=', 'sale_return_items.sale_return_id')
                ->where('sale_returns.customer_id', $customer->id);

            if ($start && $end) {
                $custRetQuery->whereBetween('sale_returns.created_at', [$start, $end]);
            } elseif ($start) {
                $custRetQuery->where('sale_returns.created_at', '>=', $start);
            } elseif ($end) {
                $custRetQuery->where('sale_returns.created_at', '<=', $end);
            }

            $custReturns = $custRetQuery->select(
                'sale_return_items.product_id',
                'sale_return_items.qty',
                'sale_return_items.line_total',
                'sale_return_items.purchase_price',
                'sale_return_items.is_manual'
            )->get();

            foreach ($custReturns as $cr) {
                $custRevenue -= (float) $cr->line_total;
                $rAvg = (float) ($cr->purchase_price ?? 0);
                if ($rAvg <= 0 && $cr->product_id) {
                    $rAvg = $avgPriceMap[$cr->product_id] ?? 0;
                }
                $custCogs -= (float) ($cr->qty ?? 0) * $rAvg;
            }

            $custProfit = $custRevenue - $custCogs;

            if ($custRevenue > 0 || $custProfit != 0) {
                $customerProfits[] = [
                    'id' => $customer->id,
                    'name' => $customer->customer_name,
                    'balance' => $balanceService->getCustomerBalance($customer->id),
                    'revenue' => round($custRevenue, 2),
                    'cogs' => round($custCogs, 2),
                    'profit' => round($custProfit, 2),
                ];
            }
        }

        // Sort by profit descending and take top 10
        usort($customerProfits, function($a, $b) {
            return $b['profit'] <=> $a['profit'];
        });
        $topCustomers = array_slice($customerProfits, 0, 10);

        return response()->json([
            'products' => $productStats,
            'total_revenue' => round($totalRevenue, 2),
            'total_cogs' => round($totalCogs, 2),
            'total_gross_profit' => round($totalGrossProfit, 2),
            'total_expenses' => round($totalExpenses, 2),
            'net_profit' => round($totalGrossProfit - $totalExpenses, 2),
            'top_customers' => $topCustomers
        ]);
    }

    public function purchase_report()
    {
        $products = \App\Models\Product::orderBy('item_name')->get();
        $vendors = \App\Models\Vendor::orderBy('name')->get();
        $minDate = \App\Models\Purchase::min('purchase_date');
        $defaultStartDate = $minDate ? date('Y-m-d', strtotime($minDate)) : date('Y-01-01');
        return view('admin_panel.reporting.purchase_report', compact('products', 'vendors', 'defaultStartDate'));
    }

    public function fetchPurchaseReport(Request $request)
    {
        $startDate = $request->start_date;
        $endDate = $request->end_date;
        $productId = $request->product_id;
        $vendorId = $request->vendor_id;

        $user = auth()->user();
        $isSuperAdmin = $user ? $user->isSuperAdmin() : false;
        $effectiveBranchId = (!$isSuperAdmin && $user && method_exists($user, 'getEffectiveBranchId')) ? $user->getEffectiveBranchId() : null;

        $query = DB::table('purchases')
            ->whereNull('purchases.deleted_at')
            ->join('purchase_items', 'purchases.id', '=', 'purchase_items.purchase_id')
            ->leftJoin('products', 'purchase_items.product_id', '=', 'products.id')
            ->leftJoin('vendors', 'purchases.vendor_id', '=', 'vendors.id')
            ->leftJoin('units', 'products.unit_id', '=', 'units.id')
            ->select(
                'purchases.purchase_date',
                'purchases.invoice_no',
                DB::raw('COALESCE(vendors.name, "Unknown Vendor") as vendor_name'),
                'products.item_code',
                'products.item_name',
                'purchase_items.qty',
                DB::raw('COALESCE(units.name, purchase_items.unit, "-") as unit'),
                'purchase_items.price',
                'purchase_items.item_discount',
                'purchase_items.line_total',
                'purchases.subtotal',
                'purchases.discount',
                'purchases.extra_cost',
                'purchases.net_amount',
                'purchases.paid_amount',
                'purchases.due_amount'
            );

        if (!$isSuperAdmin) {
            if ($effectiveBranchId) {
                $query->where('purchases.branch_id', $effectiveBranchId);
            } else {
                $query->whereRaw('1 = 0');
            }
        } elseif ($request->filled('branch_id') && $request->branch_id !== 'all') {
            $query->where('purchases.branch_id', $request->branch_id);
        }

        if ($startDate && $endDate) {
            $query->whereDate('purchases.purchase_date', '>=', $startDate)
                  ->whereDate('purchases.purchase_date', '<=', $endDate);
        } elseif ($startDate) {
            $query->whereDate('purchases.purchase_date', '>=', $startDate);
        } elseif ($endDate) {
            $query->whereDate('purchases.purchase_date', '<=', $endDate);
        }
        if ($productId && $productId !== 'all') {
            $query->where('purchase_items.product_id', $productId);
        }
        if ($vendorId && $vendorId !== 'all') {
            $query->where('purchases.vendor_id', $vendorId);
        }

        $results = $query->orderBy('purchases.purchase_date', 'asc')->get();

        // Attach returns to each row
        $rows = $results->map(function ($row) {
            $returns = DB::table('purchase_return_items')
                ->join('purchase_returns', 'purchase_returns.id', '=', 'purchase_return_items.purchase_return_id')
                ->join('products', 'products.id', '=', 'purchase_return_items.product_id')
                ->where('purchase_returns.purchase_id', DB::table('purchases')->where('invoice_no', $row->invoice_no)->value('id'))
                ->where('purchase_return_items.product_id', DB::table('products')->where('item_code', $row->item_code)->value('id'))
                ->select('products.item_name', 'purchase_return_items.qty', 'purchase_return_items.line_total')
                ->get();

            $row->returns = $returns;
            return $row;
        });

        // Add manual/outsourced purchases
        $manualQuery = DB::table('sale_items')
            ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->leftJoin('vendors', 'sale_items.vendor_id', '=', 'vendors.id')
            ->where('sale_items.is_manual', 1)
            ->select(
                'sales.created_at as purchase_date',
                'sales.invoice_no',
                DB::raw('COALESCE(vendors.name, "Unknown Vendor") as vendor_name'),
                DB::raw('"MANUAL" as item_code'),
                DB::raw('CONCAT(sale_items.product_name, " (Outsourced)") as item_name'),
                'sale_items.qty',
                DB::raw('"pc" as unit'),
                'sale_items.purchase_price as price',
                DB::raw('0 as item_discount'),
                DB::raw('(sale_items.qty * sale_items.purchase_price) as line_total'),
                DB::raw('(sale_items.qty * sale_items.purchase_price) as subtotal'),
                DB::raw('0 as discount'),
                DB::raw('0 as extra_cost'),
                DB::raw('(sale_items.qty * sale_items.purchase_price) as net_amount'),
                DB::raw('(sale_items.qty * sale_items.purchase_price) as paid_amount'), // Assumed fully paid or handled in ledger
                DB::raw('0 as due_amount')
            );

        if (!$isSuperAdmin) {
            if ($effectiveBranchId) {
                $manualQuery->where('sales.branch_id', $effectiveBranchId);
            } else {
                $manualQuery->whereRaw('1 = 0');
            }
        } elseif ($request->filled('branch_id') && $request->branch_id !== 'all') {
            $manualQuery->where('sales.branch_id', $request->branch_id);
        }

        if ($startDate && $endDate) {
            $manualQuery->whereDate('sales.created_at', '>=', $startDate)
                        ->whereDate('sales.created_at', '<=', $endDate);
        } elseif ($startDate) {
            $manualQuery->whereDate('sales.created_at', '>=', $startDate);
        } elseif ($endDate) {
            $manualQuery->whereDate('sales.created_at', '<=', $endDate);
        }
        if ($vendorId && $vendorId !== 'all') {
            $manualQuery->where('sale_items.vendor_id', $vendorId);
        }

        if (!$productId || $productId === 'all') {
            $manualPurchases = $manualQuery->get();
            $manualPurchases = $manualPurchases->map(function ($row) {
                // Check if any returns exist for this manual product in this sale
                $returns = DB::table('sale_return_items')
                    ->join('sale_returns', 'sale_returns.id', '=', 'sale_return_items.sale_return_id')
                    ->where('sale_returns.sale_id', DB::table('sales')->where('invoice_no', $row->invoice_no)->value('id'))
                    ->where('sale_return_items.is_manual', 1)
                    ->where('sale_return_items.product_name', str_replace(' (Outsourced)', '', $row->item_name))
                    ->select(
                        DB::raw('CONCAT(sale_return_items.product_name, " (Outsourced)") as item_name'),
                        'sale_return_items.qty',
                        DB::raw('(sale_return_items.qty * sale_return_items.purchase_price) as line_total')
                    )
                    ->get();
                $row->returns = $returns;
                return $row;
            });
            
            $rows = $rows->concat($manualPurchases);
        }

        // Sort by date after merging
        $rows = $rows->sortBy('purchase_date')->values();

        return response()->json([
            'data' => $rows
        ]);
    }

    public function sale_report()
    {
        $customers = \App\Models\Customer::orderBy('customer_name')->get();
        $salesOfficers = \App\Models\SalesOfficer::orderBy('name')->get();
        $minDate = \App\Models\Sale::min('created_at');
        $defaultStartDate = $minDate ? date('Y-m-d', strtotime($minDate)) : date('Y-01-01');
        return view('admin_panel.reporting.sale_report', compact('customers', 'salesOfficers', 'defaultStartDate'));
    }

    public function fetchsaleReport(Request $request)
    {
        if ($request->ajax()) {
            $start = $request->start_date;
            $end = $request->end_date;
            $customerId = $request->customer_id;
            $salesOfficerId = $request->sales_officer_id;

            // Use Eloquent to handle relations and new table structure
            $query = \App\Models\Sale::with(['customer_relation.salesOfficer', 'salesOfficer', 'items.product', 'returns']);

            if ($start && $end) {
                $query->whereDate('created_at', '>=', $start)
                      ->whereDate('created_at', '<=', $end);
            } elseif ($start) {
                $query->whereDate('created_at', '>=', $start);
            } elseif ($end) {
                $query->whereDate('created_at', '<=', $end);
            }

            if ($customerId && $customerId !== 'all') {
                $query->where('customer_id', $customerId);
            }

            $province = $request->province;
            $city = $request->city;
            $area = $request->area;

            if ($province && $province !== 'all') {
                $query->whereHas('customer_relation', function($q) use ($province) {
                    $q->where('province', $province);
                });
            }

            if ($city && $city !== 'all') {
                $query->whereHas('customer_relation', function($q) use ($city) {
                    $q->where('city', $city);
                });
            }

            if ($area && $area !== 'all') {
                $query->whereHas('customer_relation', function($q) use ($area) {
                    $q->where('area', $area);
                });
            }

            if ($salesOfficerId && $salesOfficerId !== 'all') {
                $query->where(function($q) use ($salesOfficerId) {
                    $q->where('sales_officer_id', $salesOfficerId)
                      ->orWhere(function($sub) use ($salesOfficerId) {
                          $sub->whereNull('sales_officer_id')
                              ->whereHas('customer_relation', function($custQ) use ($salesOfficerId) {
                                  $custQ->where('sales_officer_id', $salesOfficerId);
                              });
                      });
                });
            }

            $sales = $query->orderBy('created_at', 'desc')->get();

            // Transform to match the structure expected by the frontend (CSV strings)
            $transformed = $sales->map(function ($sale) {
                // Construct comma-separated strings for legacy frontend support
                $productNames = $sale->items->map(function ($item) {
                    if (!$item->product) {
                        return $item->is_manual ? ($item->product_name ?? 'Manual Product') . ' (Manual)' : 'Unknown';
                    }
                    
                    $vStr = '';
                    if (!empty($item->color)) {
                        $itemVariant = [];
                        $b64Decoded = base64_decode($item->color, true);
                        if ($b64Decoded !== false) {
                            $json = json_decode($b64Decoded, true);
                            if (is_array($json)) {
                                $itemVariant = $json;
                            }
                        }
                        if (empty($itemVariant)) {
                            $json = json_decode($item->color, true);
                            if (is_array($json)) {
                                $itemVariant = $json;
                            }
                        }

                        if (!empty($itemVariant)) {
                            $sizeVal = $itemVariant['size'] ?? ($itemVariant['size_val'] ?? '');
                            $colorVal = $itemVariant['color'] ?? ($itemVariant['color_val'] ?? '');
                            $vParts = array_filter([$sizeVal, $colorVal]);
                            if (count($vParts) > 0) {
                                $vStr = ' (' . implode(' | ', $vParts) . ')';
                            }
                        } else {
                            $vStr = ' (' . $item->color . ')';
                        }
                    }
                    return $item->product->item_name . $vStr;
                })->implode(',');

                // Use SKU or Name as per preference, usually Name for reports
                $productCodes = $sale->items->map(function ($item) {
                    return $item->product ? $item->product->item_code : ($item->is_manual ? 'MANUAL' : '-');
                })->implode(',');

                // Use formatted string for display, and decimal for calculation
                $qtys = $sale->items->map(function ($item) {
                    $ppb = $item->product && $item->product->pieces_per_box > 0 ? (int) $item->product->pieces_per_box : 1;
                    $tp = (int) $item->total_pieces;
                    $mode = $item->product ? $item->product->size_mode : 'by_pieces';
                    
                    if ($mode == 'by_pieces') {
                        return $tp . ' Pcs';
                    } else {
                        $b = floor($tp / $ppb);
                        $l = $tp % $ppb;
                        $uom = $mode == 'by_bandal' ? 'Bndl' : (in_array($mode, ['by_cartons', 'by_bandal']) ? 'Ctn' : 'Box');
                        if ($b > 0 && $l > 0) {
                            return $b . ' ' . $uom . ' + ' . $l . ' Pcs';
                        } elseif ($b > 0) {
                            return $b . ' ' . $uom;
                        } else {
                            return $l . ' Pcs';
                        }
                    }
                })->implode(',');
                
                $qty_decimals = $sale->items->pluck('qty')->implode(',');
                $total_pieces_arr = $sale->items->pluck('total_pieces')->implode(',');
                $prices = $sale->items->pluck('price')->implode(','); // Unit Price
                $totals = $sale->items->pluck('total')->implode(','); // Line Total
                $isExchange = \Illuminate\Support\Str::startsWith($sale->reference ?? '', 'Exchange for');
                $netAmount = (float)$sale->total_net;

                if ($isExchange) {
                    $collected = (float)$sale->cash - (float)$sale->change;
                    if ($collected > 0) {
                        $netAmount = $collected;
                    } elseif ($collected <= 0) {
                        $refundPayment = \App\Models\CustomerPayment::where('note', 'Refund Paid for POS Exchange #'.$sale->invoice_no)->first();
                        if ($refundPayment) {
                            $netAmount = -(float)$refundPayment->amount;
                        } else {
                            $netAmount = 0;
                        }
                    }
                }

                return [
                    'id' => $sale->id,
                    'invoice_no' => $sale->invoice_no ?? ('INVSLE-' . $sale->id),
                    'reference' => $sale->reference ?? '-',
                    'product' => $productNames,      // Names
                    'product_code' => $productCodes, // Codes
                    'brand' => '-',                  // Could extract from items if needed
                    'unit' => '-',                   // Could extract
                    'per_price' => $prices,
                    'per_discount' => 0,             
                    'qty' => $qtys,
                    'qty_decimal' => $qty_decimals,
                    'total_pieces' => $total_pieces_arr,
                    'per_total' => $totals,
                    'total_net' => $netAmount,
                    'created_at' => $sale->created_at ? $sale->created_at->format('Y-m-d h:i A') : '-',
                    'customer_name' => $sale->customer_relation ? $sale->customer_relation->customer_name : ($sale->walkin_name ?: 'Walk-in'),
                    'customer_province' => $sale->customer_relation->province ?? '',
                    'customer_city' => $sale->customer_relation->city ?? '',
                    'customer_area' => $sale->customer_relation->area ?? '',
                    'sales_officer_name' => $sale->salesOfficer->name ?? ($sale->customer_relation->salesOfficer->name ?? '-'),
                    'po_no' => $sale->po_no ?? '',
                    'po_date' => $sale->po_date ? \Carbon\Carbon::parse($sale->po_date)->format('d/m/Y') : '',
                    'returns' => $sale->returns->map(function($ret) {
                         // Robust return display handling both legacy strings and new relation items
                         $retItems = $ret->items;
                         if ($retItems && $retItems->count() > 0) {
                             $pNames = $retItems->map(function($i) {
                                 if ($i->is_manual) {
                                     return $i->product_name . ' (Manual)';
                                 }
                                 if (!$i->product) return 'Unknown';
                                 
                                 $vStr = '';
                                 if (!empty($i->color)) {
                                     $itemVariant = [];
                                     $b64Decoded = base64_decode($i->color, true);
                                     if ($b64Decoded !== false) {
                                         $json = json_decode($b64Decoded, true);
                                         if (is_array($json)) {
                                             $itemVariant = $json;
                                         }
                                     }
                                     if (empty($itemVariant)) {
                                         $json = json_decode($i->color, true);
                                         if (is_array($json)) {
                                             $itemVariant = $json;
                                         }
                                     }

                                     if (!empty($itemVariant)) {
                                         $sizeVal = $itemVariant['size'] ?? ($itemVariant['size_val'] ?? '');
                                         $colorVal = $itemVariant['color'] ?? ($itemVariant['color_val'] ?? '');
                                         $vParts = array_filter([$sizeVal, $colorVal]);
                                         if (count($vParts) > 0) {
                                             $vStr = ' (' . implode(' | ', $vParts) . ')';
                                         }
                                     }
                                 }
                                 return $i->product->item_name . $vStr;
                             })->implode(', ');
                             
                             $pQtys = $retItems->pluck('qty')->implode(', ');
                             $pTotal = $retItems->sum('line_total');
                         } else {
                             $pNames = $ret->product ?? '-';
                             $pQtys = $ret->qty ?? 0;
                             $pTotal = $ret->net_amount ?? 0;
                         }

                         return [
                            'product' => $pNames,
                            'qty' => $pQtys,
                            'per_total' => $pTotal
                         ];
                    })
                ];
            });

            // Calculate Expenses for date range
            $expenseQueryV1 = DB::table('expense_vouchers');
            $expenseQueryV2 = DB::table('voucher_masters')->where('voucher_type', 'expense');

            if ($start && $end) {
                $expenseQueryV1->whereDate('entry_date', '>=', $start)->whereDate('entry_date', '<=', $end);
                $expenseQueryV2->whereDate('date', '>=', $start)->whereDate('date', '<=', $end);
            } elseif ($start) {
                $expenseQueryV1->whereDate('entry_date', '>=', $start);
                $expenseQueryV2->whereDate('date', '>=', $start);
            } elseif ($end) {
                $expenseQueryV1->whereDate('entry_date', '<=', $end);
                $expenseQueryV2->whereDate('date', '<=', $end);
            }

            $totalExpenses = (float) $expenseQueryV1->sum('total_amount') + (float) $expenseQueryV2->sum('total_amount');

            // Calculate Total COGS for fetched sales
            $totalCogs = 0;
            foreach ($sales as $sale) {
                foreach ($sale->items as $item) {
                    $purchPrice = 0;
                    if (isset($item->purchase_price) && (float)$item->purchase_price > 0) {
                        $purchPrice = (float) $item->purchase_price;
                    } elseif ($item->product) {
                        $purchPrice = (float) ($item->product->purchase_price_per_piece ?? 0);
                    }
                    $totalCogs += ((float) $item->total_pieces) * $purchPrice;
                }
            }

            return response()->json([
                'sales' => $transformed,
                'summary' => [
                    'expenses' => $totalExpenses,
                    'cogs'     => $totalCogs,
                ]
            ]);
        }

        return view('admin_panel.reporting.sale_report');
    }

    public function customer_ledger_report()
    {
        $user = auth()->user();
        $custQ = DB::table('customers')->select('id', 'customer_name', 'zone', 'province', 'city', 'area');
        if ($user && !$user->isSuperAdmin()) {
            $effBranch = method_exists($user, 'getEffectiveBranchId') ? $user->getEffectiveBranchId() : ($user->branch_id ?? null);
            $custQ->when($effBranch, fn($q) => $q->where('branch_id', $effBranch), fn($q) => $q->whereRaw('1 = 0'));
        }
        $customers = $custQ->orderBy('customer_name')->get();
        $zones = \App\Models\Zone::orderBy('zone')->get();

        return view('admin_panel.reporting.customer_ledger_report', compact('customers', 'zones'));
    }

    public function fetch_customer_ledger(Request $request)
    {
        $customerId = $request->customer_id;
        $zoneId = $request->zone_id;
        $start = $request->start_date ?: '2000-01-01';
        $end = $request->end_date ?: date('Y-m-d');

        $balanceService = app(\App\Services\BalanceService::class);
        $authUser = auth()->user();
        $branchScopeId = ($authUser && !$authUser->isSuperAdmin())
            ? (method_exists($authUser, 'getEffectiveBranchId') ? $authUser->getEffectiveBranchId() : ($authUser->branch_id ?? -1))
            : null;

        // If "all" or empty, fetch for ALL customers
        if (!$customerId || $customerId === 'all') {
            // Get all customers who have journal entries
            $customerIds = \App\Models\JournalEntry::where('party_type', \App\Models\Customer::class)
                ->distinct()
                ->pluck('party_id')
                ->toArray();

            // Also include customers with opening balance
            $obCustomerIds = \App\Models\Customer::where('opening_balance', '>', 0)
                ->pluck('id')
                ->toArray();

            $allIds = array_unique(array_merge($customerIds, $obCustomerIds));

            if ($branchScopeId !== null) {
                $validBranchIds = \App\Models\Customer::where('branch_id', $branchScopeId)->pluck('id')->toArray();
                $allIds = array_intersect($allIds, $validBranchIds);
            }

            // Apply zone filter if provided
            if ($zoneId) {
                // Filter allIds to only those customers who belong to the selected zone
                $validZoneIds = \App\Models\Customer::where('zone', $zoneId)->pluck('id')->toArray();
                $allIds = array_intersect($allIds, $validZoneIds);
            }

            $provLedger = $request->province;
            $cityLedger = $request->city;
            $areaLedger = $request->area;
            if (($provLedger && $provLedger !== 'all') || ($cityLedger && $cityLedger !== 'all') || ($areaLedger && $areaLedger !== 'all')) {
                $locQ = \App\Models\Customer::query();
                if ($provLedger && $provLedger !== 'all') $locQ->where('province', $provLedger);
                if ($cityLedger && $cityLedger !== 'all') $locQ->where('city', $cityLedger);
                if ($areaLedger && $areaLedger !== 'all') $locQ->where('area', $areaLedger);
                $validLocIds = $locQ->pluck('id')->toArray();
                $allIds = array_intersect($allIds, $validLocIds);
            }

            $allTransactions = [];
            $totalOpening = 0;
            $totalClosing = 0;

            foreach ($allIds as $cid) {
                $ledgerData = $balanceService->getCustomerLedger($cid, $start, $end);
                $customerName = $ledgerData['customer']->customer_name ?? 'Unknown';
                $totalOpening += $ledgerData['opening_balance'];

                foreach ($ledgerData['transactions'] as $row) {
                    $desc = $row['description'] ?? '';

                    // Try to find payment account name for receipt entries
                    $accountName = '';
                    if ($row['credit'] > 0 && $row['source_type']) {
                        $accountName = $this->getPaymentAccountName($row['source_type'], $row['source_id']);
                    }
                    if ($accountName) {
                        $desc .= ' [A/C: ' . $accountName . ']';
                    }

                    $ref = '-';
                    if (preg_match('/(?:Invoice|Return|Receipt|Payment|Voucher|RV|PV|JV) #(\S+)/i', $desc, $matches)) {
                        $ref = $matches[1];
                    }

                    $entryDate = $row['date'];
                    if ($entryDate instanceof \Carbon\Carbon) {
                        $formattedDate = $entryDate->format('d-M-Y');
                        $sortDate = $entryDate->format('Y-m-d');
                    } else {
                        $formattedDate = \Carbon\Carbon::parse($entryDate)->format('d-M-Y');
                        $sortDate = \Carbon\Carbon::parse($entryDate)->format('Y-m-d');
                    }

                    $invoiceUrl = null;
                    if (($row['source_type'] ?? '') === \App\Models\SaleReturn::class || str_starts_with(strtoupper($ref), 'SR-')) {
                        $srId = !empty($row['source_id']) && ($row['source_type'] ?? '') === \App\Models\SaleReturn::class
                            ? $row['source_id']
                            : \App\Models\SaleReturn::where('return_invoice', $ref)->value('id');
                        if ($srId) {
                            $invoiceUrl = route('sale.return.view', $srId);
                        }
                    } elseif (($row['source_type'] ?? '') === \App\Models\Sale::class || ($row['source_type'] ?? '') === 'Sale' || ($row['source_type'] ?? '') === 'SaleInvoice') {
                        if (!empty($row['source_id'])) {
                            $invoiceUrl = route('sales.invoice', $row['source_id']);
                        }
                    }
                    if (!$invoiceUrl && $ref !== '-' && !str_starts_with(strtoupper($ref), 'SR-')) {
                        $saleId = \App\Models\Sale::where('invoice_no', $ref)->orWhere('id', $ref)->value('id');
                        if ($saleId) {
                            $invoiceUrl = route('sales.invoice', $saleId);
                        }
                    }

                    $allTransactions[] = [
                        'sort_date' => $sortDate,
                        'date' => $formattedDate,
                        'invoice' => $ref,
                        'invoice_url' => $invoiceUrl,
                        'description' => $desc,
                        'customer_name' => $customerName,
                        'debit' => $row['debit'] ?? 0,
                        'credit' => $row['credit'] ?? 0,
                        'balance' => $row['balance'] ?? 0,
                    ];
                }

                $totalClosing += $ledgerData['closing_balance'] ?? $ledgerData['opening_balance'];
            }

            // Sort by date
            usort($allTransactions, function ($a, $b) {
                return strcmp($a['sort_date'], $b['sort_date']);
            });

            // Recalculate running balance across all
            $running = $totalOpening;
            foreach ($allTransactions as &$t) {
                $running += ($t['debit'] - $t['credit']);
                $t['balance'] = $running;
            }

            return response()->json([
                'customer' => (object)['customer_name' => 'All Customers'],
                'opening_balance' => $totalOpening,
                'closing_balance' => $totalClosing,
                'transactions' => $allTransactions,
                'report_period' => "$start to $end",
            ]);
        }

        // Single customer
        $customer = DB::table('customers')
            ->where('id', $customerId)
            ->when($branchScopeId !== null, fn($q) => $q->where('branch_id', $branchScopeId))
            ->first();
        if (!$customer) {
            return response()->json(['error' => 'Customer not found'], 400);
        }

        $ledgerData = $balanceService->getCustomerLedger($customerId, $start, $end);

        $transactions = collect($ledgerData['transactions'])->map(function ($row) {
            $desc = $row['description'] ?? '';

            // Try to find payment account name for receipt entries
            $accountName = '';
            if ($row['credit'] > 0 && ($row['source_type'] ?? null)) {
                $accountName = $this->getPaymentAccountName($row['source_type'], $row['source_id']);
            }
            if ($accountName) {
                $desc .= ' [A/C: ' . $accountName . ']';
            }

            $ref = '-';
            if (preg_match('/(?:Invoice|Return|Receipt|Payment|Voucher|RV|PV|JV) #(\S+)/i', $desc, $matches)) {
                $ref = $matches[1];
            }

            $invoiceUrl = null;
            if (($row['source_type'] ?? '') === \App\Models\SaleReturn::class || str_starts_with(strtoupper($ref), 'SR-')) {
                $srId = !empty($row['source_id']) && ($row['source_type'] ?? '') === \App\Models\SaleReturn::class
                    ? $row['source_id']
                    : \App\Models\SaleReturn::where('return_invoice', $ref)->value('id');
                if ($srId) {
                    $invoiceUrl = route('sale.return.view', $srId);
                }
            } elseif (($row['source_type'] ?? '') === \App\Models\Sale::class || ($row['source_type'] ?? '') === 'Sale' || ($row['source_type'] ?? '') === 'SaleInvoice') {
                if (!empty($row['source_id'])) {
                    $invoiceUrl = route('sales.invoice', $row['source_id']);
                }
            }
            if (!$invoiceUrl && $ref !== '-' && !str_starts_with(strtoupper($ref), 'SR-')) {
                $saleId = \App\Models\Sale::where('invoice_no', $ref)->orWhere('id', $ref)->value('id');
                if ($saleId) {
                    $invoiceUrl = route('sales.invoice', $saleId);
                }
            }

            $entryDate = $row['date'];
            if ($entryDate instanceof \Carbon\Carbon) {
                $formattedDate = $entryDate->format('d-M-Y');
            } else {
                $formattedDate = \Carbon\Carbon::parse($entryDate)->format('d-M-Y');
            }

            return [
                'date' => $formattedDate,
                'invoice' => $ref,
                'invoice_url' => $invoiceUrl,
                'description' => $desc,
                'debit' => $row['debit'] ?? 0,
                'credit' => $row['credit'] ?? 0,
                'balance' => $row['balance'] ?? 0,
            ];
        });

        // Check if customer is both (Customer & Vendor)
        $isBoth = ($customer->party_type ?? '') === 'both' || !empty($customer->linked_vendor_id);
        $linkedVendor = $isBoth ? \App\Models\Vendor::find($customer->linked_vendor_id) : null;
        $combinedLedger = null;
        if ($isBoth) {
            $combinedLedger = $balanceService->getCombinedPartyLedger($customer->id, $customer->linked_vendor_id, $start, $end);
        }

        return response()->json([
            'customer' => $customer,
            'is_both' => $isBoth,
            'linked_vendor' => $linkedVendor,
            'opening_balance' => $ledgerData['opening_balance'],
            'closing_balance' => $ledgerData['closing_balance'] ?? $ledgerData['opening_balance'],
            'transactions' => $transactions,
            'combined_ledger' => $combinedLedger,
            'report_period' => "$start to $end",
        ]);
    }

    /**
     * Get the payment account name from voucher source
     */
    private function getPaymentAccountName($sourceType, $sourceId)
    {
        try {
            if ($sourceType === \App\Models\VoucherMaster::class && $sourceId) {
                // Look at VoucherDetail for the debit side (cash/bank account)
                $voucherDetail = \App\Models\VoucherDetail::where('voucher_master_id', $sourceId)
                    ->where('debit', '>', 0)
                    ->first();
                if ($voucherDetail && $voucherDetail->account_id) {
                    $account = \App\Models\Account::find($voucherDetail->account_id);
                    return $account ? $account->title : '';
                }
            } elseif ($sourceType === \App\Models\PaymentVoucher::class && $sourceId) {
                $pv = \App\Models\PaymentVoucher::find($sourceId);
                if ($pv && $pv->row_account_id) {
                    $account = \App\Models\Account::find($pv->row_account_id);
                    return $account ? $account->title : '';
                }
            }
        } catch (\Exception $e) {
            // Silently fail
        }
        return '';
    }

    public function vendor_ledger_report()
    {
        $vendors = DB::table('vendors')->select('id', 'name')->orderBy('name')->get();

        return view('admin_panel.reporting.vendor_ledger_report', compact('vendors'));
    }

    public function fetch_vendor_ledger(Request $request)
    {
        $vendorId = $request->vendor_id;
        $start = $request->start_date ?: '2000-01-01';
        $end = $request->end_date ?: date('Y-m-d');

        $balanceService = app(\App\Services\BalanceService::class);

        // If "all" or empty, fetch for ALL vendors
        if (!$vendorId || $vendorId === 'all') {
            $vendorIds = \App\Models\JournalEntry::where('party_type', \App\Models\Vendor::class)
                ->distinct()
                ->pluck('party_id')
                ->toArray();

            // Also include vendors with opening balance
            $obVendorIds = \App\Models\Vendor::where('opening_balance', '>', 0)
                ->pluck('id')
                ->toArray();

            $allIds = array_unique(array_merge($vendorIds, $obVendorIds));

            $allTransactions = [];
            $totalOpening = 0;
            $totalClosing = 0;

            foreach ($allIds as $vid) {
                $ledgerData = $balanceService->getVendorLedger($vid, $start, $end);
                $vendorName = $ledgerData['vendor']->name ?? 'Unknown';
                $totalOpening += $ledgerData['opening_balance'];

                foreach ($ledgerData['transactions'] as $row) {
                    $desc = $row['description'] ?? '';

                    $accountName = '';
                    if ($row['debit'] > 0 && ($row['source_type'] ?? null)) {
                        $accountName = $this->getPaymentAccountName($row['source_type'], $row['source_id']);
                    }
                    if ($accountName) {
                        $desc .= ' [A/C: ' . $accountName . ']';
                    }

                    $ref = '-';
                    if (preg_match('/PUR-(\S+)/', $desc, $matches)) {
                        $ref = 'PUR-' . $matches[1];
                    } elseif (preg_match('/Payment #(\S+)/', $desc, $matches)) {
                        $ref = $matches[1];
                    } elseif (preg_match('/Purchase #(\S+)/', $desc, $matches)) {
                        $ref = $matches[1];
                    }

                    $entryDate = $row['date'];
                    if ($entryDate instanceof \Carbon\Carbon) {
                        $formattedDate = $entryDate->format('d-M-Y');
                        $sortDate = $entryDate->format('Y-m-d');
                    } else {
                        $formattedDate = \Carbon\Carbon::parse($entryDate)->format('d-M-Y');
                        $sortDate = \Carbon\Carbon::parse($entryDate)->format('Y-m-d');
                    }

                    $invoiceUrl = null;
                    $editUrl = null;
                    if (($row['source_type'] ?? '') === \App\Models\Purchase::class || ($row['source_type'] ?? '') === 'Purchase') {
                        if (!empty($row['source_id'])) {
                            $invoiceUrl = route('purchase.invoice', $row['source_id']);
                            $editUrl = route('purchase.edit', $row['source_id']);
                        }
                    }
                    if (!$invoiceUrl && $ref !== '-') {
                        $purchase = \App\Models\Purchase::where('invoice_no', $ref)->orWhere('id', $ref)->first();
                        if ($purchase) {
                            $invoiceUrl = route('purchase.invoice', $purchase->id);
                            $editUrl = route('purchase.edit', $purchase->id);
                        }
                    }

                    $allTransactions[] = [
                        'sort_date'         => $sortDate,
                        'date'              => $formattedDate,
                        'invoice'           => $ref,
                        'invoice_no'        => $row['invoice_no'] ?? ($ref !== '-' ? $ref : null),
                        'invoice_url'       => $invoiceUrl,
                        'edit_url'          => $editUrl,
                        'vendor_invoice_no' => $row['vendor_invoice_no'] ?? null,
                        'source_type'       => $row['source_type'] ?? null,
                        'description'       => $desc,
                        'vendor_name'       => $vendorName,
                        'debit'             => $row['debit'] ?? 0,
                        'credit'            => $row['credit'] ?? 0,
                        'balance'           => $row['balance'] ?? 0,
                    ];
                }

                $totalClosing += $ledgerData['closing_balance'] ?? $ledgerData['opening_balance'];
            }

            // Sort by date
            usort($allTransactions, function ($a, $b) {
                return strcmp($a['sort_date'], $b['sort_date']);
            });

            // Recalculate running balance across all
            $running = $totalOpening;
            foreach ($allTransactions as &$t) {
                $running += ($t['credit'] - $t['debit']);
                $t['balance'] = $running;
            }

            return response()->json([
                'vendor' => (object)['name' => 'All Vendors'],
                'opening_balance' => $totalOpening,
                'closing_balance' => $totalClosing,
                'transactions' => $allTransactions,
                'report_period' => "$start to $end",
            ]);
        }

        // Single vendor
        $vendor = DB::table('vendors')->where('id', $vendorId)->first();
        if (!$vendor) {
            return response()->json(['error' => 'Vendor not found'], 400);
        }

        $ledgerData = $balanceService->getVendorLedger($vendorId, $start, $end);

        $transactions = collect($ledgerData['transactions'])->map(function ($row) {
            $desc = $row['description'] ?? '';

            $accountName = '';
            if ($row['debit'] > 0 && ($row['source_type'] ?? null)) {
                $accountName = $this->getPaymentAccountName($row['source_type'], $row['source_id']);
            }
            if ($accountName) {
                $desc .= ' [A/C: ' . $accountName . ']';
            }

            $ref = '-';
            if (preg_match('/PUR-(\S+)/', $desc, $matches)) {
                $ref = 'PUR-' . $matches[1];
            } elseif (preg_match('/Payment #(\S+)/', $desc, $matches)) {
                $ref = $matches[1];
            } elseif (preg_match('/Purchase #(\S+)/', $desc, $matches)) {
                $ref = $matches[1];
            }

            $invoiceUrl = null;
            $editUrl = null;
            if (($row['source_type'] ?? '') === \App\Models\Purchase::class || ($row['source_type'] ?? '') === 'Purchase') {
                if (!empty($row['source_id'])) {
                    $invoiceUrl = route('purchase.invoice', $row['source_id']);
                    $editUrl = route('purchase.edit', $row['source_id']);
                }
            }
            if (!$invoiceUrl && $ref !== '-') {
                $purchase = \App\Models\Purchase::where('invoice_no', $ref)->orWhere('id', $ref)->first();
                if ($purchase) {
                    $invoiceUrl = route('purchase.invoice', $purchase->id);
                    $editUrl = route('purchase.edit', $purchase->id);
                }
            }

            $entryDate = $row['date'];
            if ($entryDate instanceof \Carbon\Carbon) {
                $formattedDate = $entryDate->format('d-M-Y');
            } else {
                $formattedDate = \Carbon\Carbon::parse($entryDate)->format('d-M-Y');
            }

            return [
                'date'              => $formattedDate,
                'invoice'           => $ref,
                'invoice_no'        => $row['invoice_no'] ?? ($ref !== '-' ? $ref : null),
                'invoice_url'       => $invoiceUrl,
                'edit_url'          => $editUrl,
                'vendor_invoice_no' => $row['vendor_invoice_no'] ?? null,
                'source_type'       => $row['source_type'] ?? null,
                'description'       => $desc,
                'debit'             => $row['debit'] ?? 0,
                'credit'            => $row['credit'] ?? 0,
                'balance'           => $row['balance'] ?? 0,
            ];
        });

        // Check if vendor is both (Customer & Vendor)
        $isBoth = ($vendor->party_type ?? '') === 'both' || !empty($vendor->linked_customer_id);
        $linkedCustomer = $isBoth ? \App\Models\Customer::find($vendor->linked_customer_id) : null;
        $combinedLedger = null;
        if ($isBoth) {
            $combinedLedger = $balanceService->getCombinedPartyLedger($vendor->linked_customer_id, $vendor->id, $start, $end);
        }

        return response()->json([
            'vendor' => $vendor,
            'is_both' => $isBoth,
            'linked_customer' => $linkedCustomer,
            'opening_balance' => $ledgerData['opening_balance'],
            'closing_balance' => $ledgerData['closing_balance'] ?? $ledgerData['opening_balance'],
            'transactions' => $transactions,
            'combined_ledger' => $combinedLedger,
            'report_period' => "$start to $end",
        ]);
    }

    public function balance_sheet_report()
    {
        return view('admin_panel.reporting.balance_sheet');
    }

    public function fetch_balance_sheet(Request $request)
    {
        $date = $request->date ?: date('Y-m-d');
        $dateEnd = $date . ' 23:59:59';
        $branchId = $this->getBranchScopeId();

        $balanceService = app(\App\Services\BalanceService::class);

        // 1. Current Assets
        // Dynamic detection of cash & bank accounts (by head or account title)
        $cashBankHeadIds = DB::table('account_heads')
            ->where(function($q) {
                $q->where('name', 'like', '%bank%')
                  ->orWhere('name', 'like', '%cash%')
                  ->orWhere('name', 'like', '%liquid%');
            })->pluck('id')->toArray();

        $assetAccounts = DB::table('accounts')
            ->where(function($q) use ($cashBankHeadIds) {
                if (!empty($cashBankHeadIds)) {
                    $q->whereIn('head_id', $cashBankHeadIds);
                } else {
                    $q->whereIn('head_id', [1, 2]);
                }
                $q->orWhere('title', 'like', '%cash%')
                  ->orWhere('title', 'like', '%bank%');
            })->get();

        $cashAccounts = [];
        $totalCashBank = 0;

        foreach ($assetAccounts as $acc) {
            $jeQuery = DB::table('journal_entries')
                ->where('account_id', $acc->id)
                ->where('entry_date', '<=', $dateEnd);
            if ($branchId !== null && \Illuminate\Support\Facades\Schema::hasColumn('journal_entries', 'branch_id')) {
                $jeQuery->where('branch_id', $branchId);
            }
            $balance = $jeQuery->selectRaw('COALESCE(SUM(debit) - SUM(credit), 0) as total')->value('total') ?? 0;

            $computed_balance = ($branchId === null ? $acc->opening_balance : 0) + $balance;
            if ($computed_balance != 0) {
                $cashAccounts[] = [
                    'id' => $acc->id,
                    'name' => $acc->title,
                    'balance' => $computed_balance
                ];
                $totalCashBank += $computed_balance;
            }
        }

        // Account Receivables
        $custQuery = DB::table('customers');
        if ($branchId !== null) $custQuery->where('branch_id', $branchId);
        if ($request->province && $request->province !== 'all') $custQuery->where('province', $request->province);
        if ($request->city && $request->city !== 'all') $custQuery->where('city', $request->city);
        if ($request->area && $request->area !== 'all') $custQuery->where('area', $request->area);
        $customers = $custQuery->get();
        $totalReceivables = 0;
        foreach ($customers as $c) {
            $bal = $balanceService->getCustomerBalanceBeforeDate($c->id, $dateEnd);
            if ($bal > 0) {
                $totalReceivables += $bal;
            }
        }

        // Stock in Trade / Inventory Valuation
        $whIdParam = 'all';
        if ($branchId !== null) {
            $branchWhId = DB::table('warehouses')->where('branch_id', $branchId)->value('id');
            $whIdParam = $branchWhId ?: -1;
        }
        $stockReq = new Request([
            'warehouse_id' => $whIdParam,
            'date_to' => $date,
            'report_mode' => 'summary'
        ]);
        $stockRes = $this->fetchItemStock($stockReq);
        $stockData = $stockRes->getData(true);
        $totalInventory = (float) ($stockData['grand_total'] ?? 0);

        // 2. Discounts & Company Claims Breakdown up to $dateEnd (Trade Value Basis)
        // Overall Discount (e.g., 15%) splits into:
        //   - Our Discount / Margin (e.g., 5%) -> ASSET & Profit Base
        //   - Customer Discount Pool (e.g., 5%) -> LIABILITY (net of discounts given on sales)
        //   - Return / Expiry / Custom Claims (e.g., 5%) -> LIABILITY
        $purchasesList = DB::table('purchases')
            ->leftJoin('vendors', 'vendors.id', '=', 'purchases.vendor_id')
            ->whereNull('purchases.deleted_at')
            ->whereIn('purchases.status_purchase', ['approved', 'posted', 'Returned', 'Partial'])
            ->where('purchases.purchase_date', '<=', $dateEnd)
            ->when($branchId !== null, fn($q) => $q->where('purchases.branch_id', $branchId))
            ->select(
                'purchases.id',
                'purchases.invoice_no',
                'purchases.purchase_date',
                'vendors.name as vendor_name',
                'purchases.total_trade_value',
                'purchases.subtotal',
                'purchases.discount',
                'purchases.additional_discount',
                'purchases.company_disc_amount',
                'purchases.our_disc_amount',
                'purchases.customer_disc_amount',
                'purchases.custom_disc_breakdown',
                'purchases.total_gst',
                'purchases.wht_amount',
                'purchases.net_amount'
            )
            ->orderBy('purchases.purchase_date', 'desc')
            ->get();

        $purchaseIds = $purchasesList->pluck('id')->toArray();
        $itemsByPurchase = collect();
        if (!empty($purchaseIds)) {
            $itemsByPurchase = DB::table('purchase_items')
                ->whereIn('purchase_id', $purchaseIds)
                ->select(
                    'purchase_id',
                    'trade_value',
                    'item_discount',
                    'company_disc_amount',
                    'our_disc_amount',
                    'customer_disc_amount',
                    'custom_disc_breakdown'
                )
                ->get()
                ->groupBy('purchase_id');
        }

        $totalTradeValue = 0;
        $totalPurchDisc = 0;
        $ourDiscTotal = 0;
        $customerDiscPool = 0;
        $returnClaimsTotal = 0;
        $customHeadsMap = [];
        $purchasesWithDiscounts = [];

        foreach ($purchasesList as $p) {
            $pTrade = (float)($p->total_trade_value > 0 ? $p->total_trade_value : ($p->subtotal > 0 ? $p->subtotal : $p->net_amount));
            $totalTradeValue += $pTrade;

            $pItems = $itemsByPurchase->get($p->id, collect());
            $itemDiscSum = (float) $pItems->sum('item_discount');
            $itemCompSum = (float) $pItems->sum('company_disc_amount');
            $itemOurSum  = (float) $pItems->sum('our_disc_amount');
            $itemCustSum = (float) $pItems->sum('customer_disc_amount');

            $pOverallDisc = $itemCompSum > 0 ? $itemCompSum : ($itemDiscSum > 0 ? $itemDiscSum : ((float)$p->company_disc_amount > 0 ? (float)$p->company_disc_amount : ((float)$p->discount + (float)$p->additional_discount)));
            $pOurDisc = $itemOurSum > 0 ? $itemOurSum : (float)$p->our_disc_amount;
            $pCustDisc = $itemCustSum > 0 ? $itemCustSum : (float)$p->customer_disc_amount;

            // Parse custom heads (Return, Expiry, Breakage, etc.) from items first, fallback to purchase header
            $pCustomHeadsAmt = 0;
            $itemHadCustom = false;
            foreach ($pItems as $it) {
                $cbList = is_string($it->custom_disc_breakdown) ? (json_decode($it->custom_disc_breakdown, true) ?: []) : (is_array($it->custom_disc_breakdown) ? $it->custom_disc_breakdown : []);
                if (!empty($cbList)) {
                    $itemHadCustom = true;
                    foreach ($cbList as $cb) {
                        $hName = trim($cb['head'] ?? 'Return / Claim');
                        $hAmt = (float)($cb['amount'] ?? 0);
                        if ($hAmt > 0) {
                            $pCustomHeadsAmt += $hAmt;
                            $customHeadsMap[$hName] = ($customHeadsMap[$hName] ?? 0) + $hAmt;
                        }
                    }
                }
            }
            if (!$itemHadCustom && !empty($p->custom_disc_breakdown)) {
                $hdrCbList = is_string($p->custom_disc_breakdown) ? (json_decode($p->custom_disc_breakdown, true) ?: []) : (is_array($p->custom_disc_breakdown) ? $p->custom_disc_breakdown : []);
                foreach ($hdrCbList as $cb) {
                    $hName = trim($cb['head'] ?? 'Return / Claim');
                    $hAmt = (float)($cb['amount'] ?? 0);
                    if ($hAmt > 0) {
                        $pCustomHeadsAmt += $hAmt;
                        $customHeadsMap[$hName] = ($customHeadsMap[$hName] ?? 0) + $hAmt;
                    }
                }
            }

            // Fallback if no split was saved on older purchases
            if ($pOurDisc <= 0 && $pCustDisc <= 0 && $pCustomHeadsAmt <= 0 && $pOverallDisc > 0) {
                $pOurDisc = $pOverallDisc;
            }

            $totalPurchDisc += $pOverallDisc;
            $ourDiscTotal += $pOurDisc;
            $customerDiscPool += $pCustDisc;
            $returnClaimsTotal += $pCustomHeadsAmt;

            if ($pOverallDisc > 0 || $pOurDisc > 0 || $pCustDisc > 0 || $pCustomHeadsAmt > 0) {
                $purchasesWithDiscounts[] = [
                    'id' => $p->id,
                    'invoice_no' => $p->invoice_no,
                    'purchase_date' => $p->purchase_date,
                    'vendor_name' => $p->vendor_name,
                    'total_trade_value' => round($pTrade, 2),
                    'discount' => round($pOverallDisc, 2),
                    'our_disc_amount' => round($pOurDisc, 2),
                    'customer_disc_amount' => round($pCustDisc, 2),
                    'return_claims_amount' => round($pCustomHeadsAmt, 2),
                    'total_gst' => round((float)$p->total_gst, 2),
                    'wht_amount' => round((float)$p->wht_amount, 2),
                    'net_amount' => round((float)$p->net_amount, 2),
                ];
            }
        }
        $purchasesWithDiscounts = array_slice($purchasesWithDiscounts, 0, 25);

        $customHeadsBreakdown = [];
        foreach ($customHeadsMap as $hName => $hAmt) {
            $customHeadsBreakdown[] = [
                'head' => $hName,
                'amount' => round($hAmt, 2),
            ];
        }

        // Sales Discounts Given to Customers up to $dateEnd
        $saleItemDiscs = DB::table('sale_items')
            ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->whereIn('sales.sale_status', ['posted', 'returned'])
            ->where('sales.created_at', '<=', $dateEnd)
            ->when($branchId !== null, fn($q) => $q->where('sales.branch_id', $branchId))
            ->selectRaw('
                COALESCE(SUM(sale_items.discount_amount), 0) as total_disc,
                COALESCE(SUM(sale_items.reg_disc_amount), 0) as total_reg_disc,
                COALESCE(SUM(sale_items.sp_disc_amount), 0) as total_sp_disc
            ')->first();

        $saleDiscs = DB::table('sales')
            ->whereIn('sale_status', ['posted', 'returned'])
            ->where('sales.created_at', '<=', $dateEnd)
            ->when($branchId !== null, fn($q) => $q->where('sales.branch_id', $branchId))
            ->selectRaw('
                COALESCE(SUM(total_extradiscount), 0) as total_extra_disc,
                COALESCE(SUM(total_reg_discount), 0) as total_reg_disc,
                COALESCE(SUM(total_sp_discount), 0) as total_sp_disc
            ')->first();

        $customerSalesDiscTotal = (float)($saleItemDiscs && $saleItemDiscs->total_disc > 0
            ? ($saleItemDiscs->total_disc + (float)($saleDiscs->total_extra_disc ?? 0))
            : ((float)($saleDiscs->total_reg_disc ?? 0) + (float)($saleDiscs->total_sp_disc ?? 0) + (float)($saleDiscs->total_extra_disc ?? 0)));

        // Liabilities:
        //   1) Accounts Payable (Vendors)
        //   2) Customer Discount Liability (e.g., 5% customer pool minus discounts already passed on sales)
        //   3) Return / Expiry / Custom Claims Liability (e.g., 5% return & custom heads)
        $vendQuery = DB::table('vendors');
        if ($branchId !== null) $vendQuery->where('branch_id', $branchId);
        if ($request->province && $request->province !== 'all') $vendQuery->where('province', $request->province);
        if ($request->city && $request->city !== 'all') $vendQuery->where('city', $request->city);
        if ($request->area && $request->area !== 'all') $vendQuery->where('area', $request->area);
        $vendors = $vendQuery->get();
        $totalPayables = 0;
        foreach ($vendors as $v) {
            $bal = $balanceService->getVendorBalanceBeforeDate($v->id, $dateEnd);
            if ($bal > 0) {
                $totalPayables += $bal;
            }
        }

        // Net Customer Discount Liability remaining after subtracting discounts given on sales
        $customerDiscLiability = max(0, $customerDiscPool - $customerSalesDiscTotal);
        $unallocatedPool = max(0, $totalPurchDisc - $ourDiscTotal - $customerDiscPool - $returnClaimsTotal);
        $returnClaimsLiability = $returnClaimsTotal + $unallocatedPool;
        $remainingDiscount = $customerDiscLiability + $returnClaimsLiability;

        // Company Discount Account Ledger Balance
        $compDiscAccount = \App\Models\Account::firstOrCreate(
            ['account_code' => 'COMP-DISC'],
            [
                'title' => 'Company Discount & Claims',
                'type' => 'Credit',
                'opening_balance' => 0,
                'status' => 1
            ]
        );
        $compDiscAccountId = $compDiscAccount->id;
        \App\Http\Controllers\AccountsHeadController::syncCompanyDiscountLedger($compDiscAccount);

        // Operating Expenses up to $dateEnd (to compute Net Profit on Trade Margin basis)
        $expV1 = DB::table('expense_vouchers')
            ->where('entry_date', '<=', $date)
            ->when($branchId !== null, fn($q) => $q->where('branch_id', $branchId))
            ->sum('total_amount');
        $expV2 = DB::table('voucher_masters')
            ->where('voucher_type', 'expense')
            ->where('date', '<=', $date)
            ->when($branchId !== null, fn($q) => $q->where('branch_id', $branchId))
            ->sum('total_amount');
        $totalExpenses = (float) $expV1 + (float) $expV2;

        // Total Sales up to $dateEnd (Profit is only realized when sales happen)
        $totalSalesNet = (float) DB::table('sales')
            ->whereIn('sale_status', ['posted', 'returned'])
            ->where('created_at', '<=', $dateEnd)
            ->when($branchId !== null, fn($q) => $q->where('branch_id', $branchId))
            ->sum('total_net');

        // Also pull Stock Valuation Audit & Customer Valuation Audit up to $date so numbers match those reports
        $auditReq = new Request(['date_to' => $date]);
        $pAudit = $this->fetchStockValuationAudit($auditReq)->getData(true);
        $pt = $pAudit['totals'] ?? [];
        $sAudit = $this->fetchCustomerValuationAudit($auditReq)->getData(true);
        $st = $sAudit['totals'] ?? [];

        if ($totalInventory <= 0 && !empty($pt['stock_value_asset'])) {
            $totalInventory = (float) $pt['stock_value_asset'];
        }

        // Assets: Cash/Bank + Receivables + Inventory
        $currentAssetsTotal = $totalCashBank + $totalReceivables + $totalInventory;
        $fixedAssetsTotal = 0;
        $totalAssets = $currentAssetsTotal + $fixedAssetsTotal;

        // Liabilities: Vendor Payables + Customer Discount Liability + Return/Custom Claims Liability
        $currentLiabilitiesTotal = $totalPayables + $customerDiscLiability + $returnClaimsLiability;

        // 3. Owner's Equity (Accounting Equation: Equity = Assets - Liabilities)
        $equityTotal = $totalAssets - $currentLiabilitiesTotal;
        $totalLiabilitiesAndEquity = $currentLiabilitiesTotal + $equityTotal;
        $netTradeProfit = $totalSalesNet > 0 ? ($ourDiscTotal - $totalExpenses) : (0 - $totalExpenses);

        return response()->json([
            'date' => date('d-M-Y', strtotime($date)),
            'assets' => [
                'cash_bank' => $cashAccounts,
                'total_cash_bank' => round($totalCashBank, 2),
                'receivables' => round($totalReceivables, 2),
                'inventory' => round($totalInventory, 2),
                'our_discount_asset' => round($ourDiscTotal, 2),
                'current_total' => round($currentAssetsTotal, 2),
                'fixed_total' => round($fixedAssetsTotal, 2),
                'total' => round($totalAssets, 2)
            ],
            'liabilities' => [
                'payables' => round($totalPayables, 2),
                'customer_discount_liability' => round($customerDiscLiability, 2),
                'return_claims_liability' => round($returnClaimsLiability, 2),
                'custom_heads_breakdown' => $customHeadsBreakdown,
                'company_discount' => round($remainingDiscount, 2),
                'company_discount_account_id' => $compDiscAccountId,
                'current_total' => round($currentLiabilitiesTotal, 2),
                'equity' => round($equityTotal, 2),
                'total' => round($totalLiabilitiesAndEquity, 2)
            ],
            'trade_profit' => [
                'total_trade_value' => round($totalTradeValue, 2),
                'overall_company_discount' => round($totalPurchDisc, 2),
                'our_margin_asset' => round($ourDiscTotal, 2),
                'total_sales_net' => round($totalSalesNet, 2),
                'total_expenses' => round($totalExpenses, 2),
                'net_trade_profit' => round($netTradeProfit, 2),
            ],
            'discounts_summary' => [
                'our_discount' => round($ourDiscTotal, 2),
                'customer_discount_pool' => round($customerDiscPool, 2),
                'customer_discount_liability' => round($customerDiscLiability, 2),
                'return_claims_liability' => round($returnClaimsLiability, 2),
                'custom_heads_breakdown' => $customHeadsBreakdown,
                'company_discount_customers' => round($remainingDiscount, 2),
                'total_purchase_discount' => round($totalPurchDisc, 2),
                'customer_sales_discount' => round($customerSalesDiscTotal, 2),
                'company_claims_balance' => round($remainingDiscount, 2),
                'company_discount_account_id' => $compDiscAccountId,
                'purchases_with_discounts' => $purchasesWithDiscounts
            ]
        ]);
    }

    public function stockValuationAudit()
    {
        $branchId = $this->getBranchScopeId();
        $vendors = \App\Models\Vendor::when($branchId !== null, fn($q) => $q->where('branch_id', $branchId))
            ->orderBy('name')
            ->get()
            ->unique(fn($v) => strtolower(trim($v->name)))
            ->values();
        return view('admin_panel.reporting.stock_valuation_audit', compact('vendors'));
    }

    public function fetchStockValuationAudit(Request $request)
    {
        $branchId = $this->getBranchScopeId();
        $dateFrom = $request->date_from;
        $dateTo = $request->date_to;
        $vendorId = $request->vendor_id;

        $query = DB::table('purchase_items as pi')
            ->join('purchases as p', 'p.id', '=', 'pi.purchase_id')
            ->leftJoin('products as prod', 'prod.id', '=', 'pi.product_id')
            ->leftJoin('vendors as v', 'v.id', '=', 'p.vendor_id')
            ->whereNull('p.deleted_at')
            ->whereIn('p.status_purchase', ['approved', 'posted', 'Returned', 'Partial'])
            ->when($branchId !== null, fn($q) => $q->where('p.branch_id', $branchId))
            ->when($dateFrom, fn($q) => $q->whereDate('p.purchase_date', '>=', $dateFrom))
            ->when($dateTo, fn($q) => $q->whereDate('p.purchase_date', '<=', $dateTo))
            ->when($vendorId && $vendorId !== 'all', fn($q) => $q->where('p.vendor_id', $vendorId))
            ->select(
                'p.id as purchase_id',
                'p.invoice_no',
                'p.purchase_date',
                'v.name as vendor_name',
                'prod.id as product_id',
                'prod.item_code',
                'prod.item_name',
                'prod.pieces_per_box as prod_ppb',
                'pi.color as variant_color',
                'pi.batch_no',
                'pi.exp_date',
                'pi.qty',
                'pi.unit',
                'pi.pieces_per_box',
                'pi.boxes_qty',
                'pi.loose_qty',
                'pi.price',
                'pi.trade_value',
                'pi.item_discount',
                'pi.our_disc_amount',
                'pi.customer_disc_amount',
                'pi.custom_disc_breakdown',
                'pi.sales_tax_on_retail',
                'pi.sales_tax_on_trade',
                'pi.gst_amount',
                'pi.wht_amount as item_wht_amount',
                'pi.wht_percent as item_wht_percent',
                'p.wht_percent as pur_wht_percent',
                'p.wht_amount as pur_wht_amount',
                'p.total_value_after_discount',
                'p.total_gst',
                'pi.line_total'
            )
            ->orderBy('p.purchase_date', 'desc')
            ->orderBy('p.id', 'desc')
            ->get();

        $rows = [];
        $totals = [
            'gross_tp' => 0,
            'own_margin' => 0,
            'purchase_tax' => 0,
            'adv_tax' => 0,
            'stock_value_asset' => 0,
            'customer_disc' => 0,
            'return_claims' => 0,
            'other_disc_liability' => 0,
            'net_payable' => 0,
        ];

        foreach ($query as $r) {
            $grossTp = (float)($r->trade_value > 0 ? $r->trade_value : ((float)$r->price * (float)$r->qty));
            $ownMargin = (float)($r->our_disc_amount ?? 0);
            $custDisc = (float)($r->customer_disc_amount ?? 0);

            $customArr = is_string($r->custom_disc_breakdown) ? (json_decode($r->custom_disc_breakdown, true) ?: []) : [];
            $returnClaims = 0;
            $headLabels = [];
            foreach ($customArr as $cb) {
                $amt = (float)($cb['amount'] ?? 0);
                if ($amt > 0) {
                    $returnClaims += $amt;
                    $headLabels[] = ($cb['head'] ?? 'Claim') . ': ' . number_format($amt, 2);
                }
            }

            // Fallback for older purchases with no split
            if ($ownMargin <= 0 && $custDisc <= 0 && $returnClaims <= 0 && (float)$r->item_discount > 0) {
                $ownMargin = (float)$r->item_discount;
            }

            $purchaseTax = (float)($r->sales_tax_on_retail > 0 ? $r->sales_tax_on_retail : ($r->sales_tax_on_trade ?: ($r->gst_amount ?? 0)));
            $beforeWht = max(0, $grossTp - $ownMargin) + $purchaseTax;

            $advTax = 0;
            if ((float)($r->item_wht_amount ?? 0) > 0) {
                $advTax = (float)$r->item_wht_amount;
            } elseif ((float)($r->item_wht_percent ?? 0) > 0) {
                $advTax = $beforeWht * ((float)$r->item_wht_percent / 100.0);
            } else {
                $purBeforeWht = (float)($r->total_value_after_discount ?? 0) + (float)($r->total_gst ?? 0);
                if ((float)($r->pur_wht_amount ?? 0) > 0 && $purBeforeWht > 0) {
                    $advTax = ((float)$r->line_total / $purBeforeWht) * (float)$r->pur_wht_amount;
                } elseif ((float)($r->pur_wht_percent ?? 0) > 0) {
                    $advTax = $beforeWht * ((float)$r->pur_wht_percent / 100.0);
                }
            }

            $stockValueAsset = $beforeWht + $advTax;
            $otherDiscLiability = $custDisc + $returnClaims;
            // Net Payable = Gross TP - Own Margin - Other Disc + Purchase Tax + Adv Tax (0.1%)
            $netPayable = max(0, $grossTp - $ownMargin - $otherDiscLiability) + $purchaseTax + $advTax;

            $ppb = (float)($r->pieces_per_box > 0 ? $r->pieces_per_box : ($r->prod_ppb > 0 ? $r->prod_ppb : 1));
            if ($r->boxes_qty > 0 || $r->loose_qty > 0) {
                $pieces = ((int)$r->boxes_qty * $ppb) + (int)$r->loose_qty;
            } elseif (in_array(strtolower($r->unit ?? ''), ['carton', 'ctn', 'box', 'bandal', 'bundal', 'bndl'])) {
                $pieces = (float)$r->qty * $ppb;
            } else {
                $pieces = (float)$r->qty;
            }

            $baseName = $r->item_name ?: 'Item';
            $displayItemName = $baseName;
            if (!empty($r->variant_color)) {
                $decoded = base64_decode($r->variant_color, true);
                $vData = ($decoded !== false) ? json_decode($decoded, true) : null;
                if (empty($vData) || !is_array($vData)) {
                    $vData = json_decode($r->variant_color, true);
                }
                if (!empty($vData) && is_array($vData)) {
                    $vName = trim($vData['name'] ?? ($vData['variant_name'] ?? ''));
                    $vSize = trim($vData['size'] ?? '');
                    $vColor = trim($vData['color'] ?? '');
                    if ($vName !== '' && strcasecmp($vName, $baseName) !== 0) {
                        $displayItemName = stripos($vName, $baseName) !== false ? $vName : ($baseName . ' — ' . $vName);
                    }
                    $extras = array_filter([$vSize !== '-' ? $vSize : '', $vColor !== '-' ? $vColor : '']);
                    if (!empty($extras)) {
                        $displayItemName .= ' (' . implode(' | ', $extras) . ')';
                    }
                }
            }

            $rows[] = [
                'purchase_id' => $r->purchase_id,
                'product_id' => $r->product_id,
                'invoice_no' => $r->invoice_no ?: ('#' . $r->purchase_id),
                'purchase_date' => $r->purchase_date ? date('d-M-Y', strtotime($r->purchase_date)) : '—',
                'vendor_name' => $r->vendor_name ?: '—',
                'item_code' => $r->item_code ?: '',
                'item_name' => $displayItemName,
                'batch_no' => $r->batch_no ?: '—',
                'exp_date' => $r->exp_date ? date('d-M-Y', strtotime($r->exp_date)) : '—',
                'pieces' => $pieces,
                'gross_tp' => round($grossTp, 2),
                'own_margin' => round($ownMargin, 2),
                'purchase_tax' => round($purchaseTax, 2),
                'adv_tax' => round($advTax, 2),
                'stock_value_asset' => round($stockValueAsset, 2),
                'customer_disc' => round($custDisc, 2),
                'return_claims' => round($returnClaims, 2),
                'return_heads' => implode(', ', $headLabels),
                'other_disc_liability' => round($otherDiscLiability, 2),
                'net_payable' => round($netPayable, 2),
            ];

            $totals['gross_tp'] += $grossTp;
            $totals['own_margin'] += $ownMargin;
            $totals['purchase_tax'] += $purchaseTax;
            $totals['adv_tax'] += $advTax;
            $totals['stock_value_asset'] += $stockValueAsset;
            $totals['customer_disc'] += $custDisc;
            $totals['return_claims'] += $returnClaims;
            $totals['other_disc_liability'] += $otherDiscLiability;
            $totals['net_payable'] += $netPayable;
        }

        foreach ($totals as $k => $v) {
            $totals[$k] = round($v, 2);
        }

        return response()->json([
            'rows' => $rows,
            'totals' => $totals,
        ]);
    }

    public function customerValuationAudit()
    {
        $branchId = $this->getBranchScopeId();
        $customers = \App\Models\Customer::when($branchId !== null, fn($q) => $q->where('branch_id', $branchId))
            ->orderBy('customer_name')
            ->get()
            ->unique(fn($c) => strtolower(trim($c->customer_name)))
            ->values();
        return view('admin_panel.reporting.customer_valuation_audit', compact('customers'));
    }

    public function fetchCustomerValuationAudit(Request $request)
    {
        $branchId = $this->getBranchScopeId();
        $dateFrom = $request->date_from;
        $dateTo = $request->date_to;
        $customerId = $request->customer_id;

        $query = DB::table('sale_items as si')
            ->join('sales as s', 's.id', '=', 'si.sale_id')
            ->leftJoin('products as prod', 'prod.id', '=', 'si.product_id')
            ->leftJoin('customers as c', 'c.id', '=', 's.customer_id')
            ->whereIn('s.sale_status', ['posted', 'returned'])
            ->when($branchId !== null, fn($q) => $q->where('s.branch_id', $branchId))
            ->when($dateFrom, fn($q) => $q->whereDate('s.created_at', '>=', $dateFrom))
            ->when($dateTo, fn($q) => $q->whereDate('s.created_at', '<=', $dateTo))
            ->when($customerId && $customerId !== 'all', fn($q) => $q->where('s.customer_id', $customerId))
            ->select(
                's.id as sale_id',
                's.invoice_no',
                's.created_at as sale_date',
                'c.id as customer_id',
                'c.customer_name',
                'prod.id as product_id',
                'prod.item_code',
                'prod.item_name',
                'si.product_name as manual_name',
                'si.color as variant_color',
                'si.total_pieces',
                'si.qty',
                'si.price',
                'si.gross_amount',
                'si.exclusive_gst_amount',
                'si.trade_activity',
                'si.discount_amount',
                'si.reg_disc_amount',
                'si.sp_disc_amount',
                'si.sales_tax_amount',
                'si.further_tax_amount',
                'si.mrp_amount',
                'si.adv_tax_amount',
                'si.total'
            )
            ->orderBy('s.created_at', 'desc')
            ->orderBy('s.id', 'desc')
            ->get();

        $rows = [];
        $totals = [
            'pieces' => 0,
            'gross_sale' => 0,
            'customer_disc' => 0,
            'tax_amount' => 0,
            'net_sale' => 0,
        ];

        foreach ($query as $r) {
            $pieces = (float)($r->total_pieces > 0 ? $r->total_pieces : $r->qty);
            $grossSale = (float)($r->gross_amount ?? 0);
            if ($grossSale <= 0) {
                if ((float)($r->exclusive_gst_amount ?? 0) > 0) {
                    $grossSale = (float)$r->exclusive_gst_amount + (float)($r->discount_amount ?? 0) + (float)($r->trade_activity ?? 0);
                } else {
                    $grossSale = (float)$r->price * $pieces;
                    if ($grossSale <= 0) {
                        $grossSale = (float)$r->total + (float)($r->discount_amount ?? 0);
                    }
                }
            }
            $custDisc = (float)($r->discount_amount > 0 ? $r->discount_amount : ((float)($r->reg_disc_amount ?? 0) + (float)($r->sp_disc_amount ?? 0)));
            $taxAmt = (float)($r->sales_tax_amount ?? 0)
                + (float)($r->further_tax_amount ?? 0)
                + (float)($r->mrp_amount ?? 0)
                + (float)($r->adv_tax_amount ?? 0);
            $netSale = (float)$r->total;

            $baseName = $r->item_name ?: ($r->manual_name ?: 'Item');
            $displayItemName = $baseName;
            if (!empty($r->variant_color)) {
                $decoded = base64_decode($r->variant_color, true);
                $vData = ($decoded !== false) ? json_decode($decoded, true) : null;
                if (empty($vData) || !is_array($vData)) {
                    $vData = json_decode($r->variant_color, true);
                }
                if (!empty($vData) && is_array($vData)) {
                    $vName = trim($vData['name'] ?? ($vData['variant_name'] ?? ''));
                    if ($vName !== '' && strcasecmp($vName, $baseName) !== 0) {
                        $displayItemName = stripos($vName, $baseName) !== false ? $vName : ($baseName . ' — ' . $vName);
                    }
                }
            }

            $rows[] = [
                'sale_id' => $r->sale_id,
                'customer_id' => $r->customer_id,
                'invoice_no' => $r->invoice_no ?: ('INV-' . $r->sale_id),
                'sale_date' => $r->sale_date ? date('d-M-Y', strtotime($r->sale_date)) : '—',
                'customer_name' => $r->customer_name ?: 'Walk-in',
                'item_code' => $r->item_code ?: '',
                'item_name' => $displayItemName,
                'pieces' => $pieces,
                'gross_sale' => round($grossSale, 2),
                'customer_disc' => round($custDisc, 2),
                'tax_amount' => round($taxAmt, 2),
                'net_sale' => round($netSale, 2),
            ];

            $totals['pieces'] += $pieces;
            $totals['gross_sale'] += $grossSale;
            $totals['customer_disc'] += $custDisc;
            $totals['tax_amount'] += $taxAmt;
            $totals['net_sale'] += $netSale;
        }

        foreach ($totals as $k => $v) {
            $totals[$k] = round($v, 2);
        }

        return response()->json([
            'rows' => $rows,
            'totals' => $totals,
        ]);
    }

    public function salePurchaseComparison()
    {
        return view('admin_panel.reporting.sale_purchase_comparison');
    }

    public function fetchSalePurchaseComparison(Request $request)
    {
        $branchId = $this->getBranchScopeId();
        $dateFrom = $request->date_from;
        $dateTo = $request->date_to;

        // 1. Purchase Totals
        $pAudit = $this->fetchStockValuationAudit($request)->getData(true);
        $pt = $pAudit['totals'] ?? [];

        // 2. Sale Totals
        $sAudit = $this->fetchCustomerValuationAudit($request)->getData(true);
        $st = $sAudit['totals'] ?? [];

        // 3. Operating Expenses
        $expV1 = DB::table('expense_vouchers')
            ->when($branchId !== null, fn($q) => $q->where('branch_id', $branchId))
            ->when($dateFrom, fn($q) => $q->whereDate('entry_date', '>=', $dateFrom))
            ->when($dateTo, fn($q) => $q->whereDate('entry_date', '<=', $dateTo))
            ->sum('total_amount');
        $expV2 = DB::table('voucher_masters')
            ->where('voucher_type', 'expense')
            ->when($branchId !== null, fn($q) => $q->where('branch_id', $branchId))
            ->when($dateFrom, fn($q) => $q->whereDate('date', '>=', $dateFrom))
            ->when($dateTo, fn($q) => $q->whereDate('date', '<=', $dateTo))
            ->sum('total_amount');
        $expenses = (float)$expV1 + (float)$expV2;

        $custPool = (float)($pt['customer_disc'] ?? 0);
        $custGiven = (float)($st['customer_disc'] ?? 0);
        $remainingCustLiab = max(0, $custPool - $custGiven);
        $returnClaimsLiab = (float)($pt['return_claims'] ?? 0);
        $ownMarginPool = (float)($pt['own_margin'] ?? 0);
        $netSale = (float)($st['net_sale'] ?? 0);

        return response()->json([
            'purchase' => $pt,
            'sale' => $st,
            'comparison' => [
                'customer_disc_pool' => round($custPool, 2),
                'customer_disc_given' => round($custGiven, 2),
                'remaining_customer_liability' => round($remainingCustLiab, 2),
                'return_claims_liability' => round($returnClaimsLiab, 2),
                'total_other_liabilities' => round($remainingCustLiab + $returnClaimsLiab, 2),
                'own_margin_pool' => round($ownMarginPool, 2),
                'operating_expenses' => round($expenses, 2),
                'has_sales' => $netSale > 0,
            ]
        ]);
    }

    /**
     * Render Purchase / Sale Discounts & Tax Comparison (Item Wise) Report (PDF pattern).
     */
    public function itemTaxDiscountComparison()
    {
        $branchScopeId = $this->getBranchScopeId();
        $branches = $branchScopeId === null
            ? \App\Models\Branch::orderBy('name')->get()
            : \App\Models\Branch::where('id', $branchScopeId)->get();
        $categories = \App\Models\Category::orderBy('name')->get();

        return view('admin_panel.reporting.item_tax_discount_comparison', compact('branches', 'categories'));
    }

    /**
     * Fetch Purchase / Sale Discounts & Tax Comparison (Item Wise) JSON payload.
     */
    public function fetchItemTaxDiscountComparison(Request $request)
    {
        $scopeBranchId = $this->getBranchScopeId();
        if ($scopeBranchId !== null) {
            $branchFilter = $scopeBranchId;
        } elseif ($request->filled('branch_id') && $request->branch_id !== 'all') {
            $branchFilter = (int) $request->branch_id;
        } else {
            $branchFilter = null;
        }

        $dateFrom = $request->input('date_from');
        $dateTo = $request->input('date_to');
        $categoryId = $request->input('category_id');
        $taxGroupFilter = $request->input('tax_group', 'all');
        $groupMode = $request->input('group_mode', 'tax_schedule'); // 'tax_schedule' | 'tax_and_category'
        $comparisonMode = $request->input('comparison_mode', 'matched_sold_qty'); // 'matched_sold_qty' | 'period_totals'
        $search = trim((string) $request->input('search', ''));

        // 1. Build Purchase Pools (Batch-exact + Product weighted-average per piece)
        $purPools = $this->buildPurchaseComparisonPools($branchFilter, $dateFrom, $dateTo, $comparisonMode);

        // 2. Query Posted/Returned Sale Items in period
        $saleRowsRaw = DB::table('sale_items as si')
            ->join('sales as s', 's.id', '=', 'si.sale_id')
            ->leftJoin('products as prod', 'prod.id', '=', 'si.product_id')
            ->leftJoin('categories as cat', 'cat.id', '=', DB::raw('COALESCE(si.category_id, prod.category_id)'))
            ->leftJoin('tax_types as tt', 'tt.id', '=', 'prod.tax_type_id')
            ->whereIn('s.sale_status', ['posted', 'returned'])
            ->when($branchFilter !== null, fn($q) => $q->where('s.branch_id', $branchFilter))
            ->when($dateFrom, fn($q) => $q->whereDate('s.created_at', '>=', $dateFrom))
            ->when($dateTo, fn($q) => $q->whereDate('s.created_at', '<=', $dateTo))
            ->when($categoryId && $categoryId !== 'all', function ($q) use ($categoryId) {
                $q->whereRaw('COALESCE(si.category_id, prod.category_id) = ?', [(int) $categoryId]);
            })
            ->select(
                's.id as sale_id',
                'si.product_id',
                'prod.item_code',
                'prod.item_name',
                'prod.pieces_per_box as prod_ppb',
                'prod.is_third_schedule as prod_is_third',
                'prod.tax_type_id',
                'si.product_name as manual_name',
                'si.color as variant_color',
                'si.batch_no',
                'si.qty',
                'si.total_pieces',
                'si.price',
                'si.gross_amount',
                'si.exclusive_gst_amount',
                'si.discount_amount',
                'si.reg_disc_amount',
                'si.sp_disc_amount',
                'si.sales_tax_percent',
                'si.sales_tax_amount',
                'si.further_tax_amount',
                'si.mrp_amount',
                'si.adv_tax_amount',
                'si.trade_activity',
                'cat.name as category_name',
                'tt.title as tax_title',
                'tt.tax_applied_on',
                'tt.mrp_tax_active',
                'tt.st_sale_rate',
                'tt.st_purchase_rate'
            )
            ->orderBy('prod.item_code')
            ->orderBy('prod.item_name')
            ->orderBy('si.batch_no')
            ->get();

        // Aggregate Sale items by (product_id / manual_name, normalized batch_no)
        $aggregated = [];

        foreach ($saleRowsRaw as $r) {
            $pid = (int) ($r->product_id ?? 0);
            $batchKey = strtoupper(trim((string) ($r->batch_no ?? '')));

            $baseName = $r->item_name ?: ($r->manual_name ?: 'Item');
            $displayItemName = $this->resolveComparisonItemTitle($baseName, $r->variant_color);
            $itemCode = trim((string) ($r->item_code ?? ''));
            if ($itemCode === '' && $pid > 0) {
                $itemCode = str_pad((string) $pid, 4, '0', STR_PAD_LEFT);
            }

            if ($search !== '') {
                $haystack = strtolower($itemCode . ' ' . $displayItemName . ' ' . $batchKey);
                if (!str_contains($haystack, strtolower($search))) {
                    continue;
                }
            }

            $soldPieces = (float) ($r->total_pieces > 0 ? $r->total_pieces : $r->qty);
            $grossAmt = (float) ($r->gross_amount ?? 0);
            if ($grossAmt <= 0) {
                $grossAmt = (float) $r->price * $soldPieces;
                if ($grossAmt <= 0) {
                    $grossAmt = (float) ($r->exclusive_gst_amount ?? 0) + (float) ($r->discount_amount ?? 0) + (float) ($r->trade_activity ?? 0);
                }
            }

            $saleRegDisc = (float) ($r->reg_disc_amount ?? 0);
            $saleSplDisc = (float) ($r->sp_disc_amount ?? 0);
            if ($saleRegDisc == 0.0 && $saleSplDisc == 0.0 && (float) ($r->discount_amount ?? 0) > 0) {
                $saleRegDisc = (float) $r->discount_amount;
            }

            $rawTaxTitle = strtoupper(trim((string) ($r->tax_title ?? '')));
            $isNonThird = str_contains($rawTaxTitle, 'NON THIRD') || str_contains($rawTaxTitle, 'NON-THIRD') || str_contains($rawTaxTitle, 'NON 3RD');
            $isSaleThird = !$isNonThird && (
                (bool) ($r->prod_is_third ?? false)
                || ($r->tax_applied_on === 'retail_value')
                || (bool) ($r->mrp_tax_active ?? false)
                || str_contains($rawTaxTitle, 'THIRD SCHEDULE')
                || str_contains($rawTaxTitle, '3RD SCHEDULE')
                || str_contains($rawTaxTitle, 'MRP')
                || (float) ($r->mrp_amount ?? 0) > 0
            );

            $saleMrp = (float) ($r->mrp_amount ?? 0);
            $saleSt = (float) ($r->sales_tax_amount ?? 0);
            if ($isSaleThird && $saleMrp <= 0 && $saleSt > 0) {
                $saleMrp = $saleSt;
                $saleSt = 0.0;
            }

            $saleUrc = (float) ($r->further_tax_amount ?? 0);
            $saleExc = 0.0;
            $saleAdv = (float) ($r->adv_tax_amount ?? 0);
            $rowTradeActivity = (float) ($r->trade_activity ?? 0);

            $aggKey = ($pid > 0 ? $pid : ('M_' . md5($displayItemName))) . '|' . $batchKey;
            if (!isset($aggregated[$aggKey])) {
                $aggregated[$aggKey] = [
                    'product_id' => $pid,
                    'item_code' => $itemCode,
                    'item_title' => $displayItemName,
                    'batch_no' => trim((string) ($r->batch_no ?? '')),
                    'norm_batch' => $batchKey,
                    'category_name' => trim((string) ($r->category_name ?? '')),
                    'tax_title' => $rawTaxTitle,
                    'is_third' => $isSaleThird,
                    'sale_gst_rate' => (float) ($r->sales_tax_percent ?: ($r->st_sale_rate ?? 0)),
                    'sale_qty' => 0.0,
                    'sale_amount' => 0.0,
                    'sale_r_disc' => 0.0,
                    'sale_s_disc' => 0.0,
                    'sale_s_tax' => 0.0,
                    'sale_mrp' => 0.0,
                    'sale_urc' => 0.0,
                    'sale_exc' => 0.0,
                    'sale_adv' => 0.0,
                    'pur_r_disc' => 0.0,
                    'pur_s_disc' => 0.0,
                    'pur_s_tax' => 0.0,
                    'pur_mrp' => 0.0,
                    'pur_urc' => 0.0,
                    'pur_exc' => 0.0,
                    'pur_adv' => 0.0,
                    'pur_is_third' => false,
                    'pur_gst_rate' => 0.0,
                    'sale_ids' => [],
                    'misc_activity' => 0.0,
                ];
            }

            $aggregated[$aggKey]['sale_qty'] += $soldPieces;
            $aggregated[$aggKey]['sale_amount'] += $grossAmt;
            $aggregated[$aggKey]['sale_r_disc'] += $saleRegDisc;
            $aggregated[$aggKey]['sale_s_disc'] += $saleSplDisc;
            $aggregated[$aggKey]['sale_s_tax'] += $saleSt;
            $aggregated[$aggKey]['sale_mrp'] += $saleMrp;
            $aggregated[$aggKey]['sale_urc'] += $saleUrc;
            $aggregated[$aggKey]['sale_exc'] += $saleExc;
            $aggregated[$aggKey]['sale_adv'] += $saleAdv;
            $aggregated[$aggKey]['sale_ids'][$r->sale_id] = true;
            $aggregated[$aggKey]['misc_activity'] += $rowTradeActivity;
            if ((float) ($r->sales_tax_percent ?? 0) > 0) {
                $aggregated[$aggKey]['sale_gst_rate'] = (float) $r->sales_tax_percent;
            }
        }

        // Attach Purchase figures (Matched to Sold Qty OR Actual Period Totals)
        $matchedBatchKeys = [];
        foreach ($aggregated as $aggKey => &$entry) {
            $pid = $entry['product_id'];
            $normBatch = $entry['norm_batch'];
            $batchPoolKey = $pid . '|' . $normBatch;

            if ($comparisonMode === 'period_totals') {
                $matchedBatchKeys[$batchPoolKey] = true;
                $src = $purPools['by_batch'][$batchPoolKey] ?? null;
                if ($src) {
                    $entry['pur_r_disc'] = $src['r_disc'];
                    $entry['pur_s_disc'] = $src['s_disc'];
                    $entry['pur_s_tax'] = $src['s_tax'];
                    $entry['pur_mrp'] = $src['mrp'];
                    $entry['pur_urc'] = $src['urc'];
                    $entry['pur_exc'] = $src['exc'];
                    $entry['pur_adv'] = $src['adv'];
                    $entry['pur_is_third'] = $src['is_third'];
                    $entry['pur_gst_rate'] = $src['gst_pct'];
                }
            } else {
                // Matched to Sold Qty: exact batch pool first, fallback to product weighted-average
                $src = ($normBatch !== '' && isset($purPools['by_batch'][$batchPoolKey]))
                    ? $purPools['by_batch'][$batchPoolKey]
                    : ($purPools['by_product'][$pid] ?? null);

                if ($src && $src['pieces'] > 0) {
                    $factor = $entry['sale_qty'] / $src['pieces'];
                    $entry['pur_r_disc'] = $src['r_disc'] * $factor;
                    $entry['pur_s_disc'] = $src['s_disc'] * $factor;
                    $entry['pur_s_tax'] = $src['s_tax'] * $factor;
                    $entry['pur_mrp'] = $src['mrp'] * $factor;
                    $entry['pur_urc'] = $src['urc'] * $factor;
                    $entry['pur_exc'] = $src['exc'] * $factor;
                    $entry['pur_adv'] = $src['adv'] * $factor;
                    $entry['pur_is_third'] = $src['is_third'];
                    $entry['pur_gst_rate'] = $src['gst_pct'];
                }
            }
        }
        unset($entry);

        // In 'period_totals' mode, also include purchases in period that had no sales in period
        if ($comparisonMode === 'period_totals') {
            foreach ($purPools['by_batch'] as $batchPoolKey => $pSrc) {
                if (isset($matchedBatchKeys[$batchPoolKey])) {
                    continue;
                }
                if ($categoryId && $categoryId !== 'all' && (int) ($pSrc['category_id'] ?? 0) !== (int) $categoryId) {
                    continue;
                }
                if ($search !== '') {
                    $haystack = strtolower(($pSrc['item_code'] ?? '') . ' ' . ($pSrc['item_title'] ?? '') . ' ' . ($pSrc['batch_no'] ?? ''));
                    if (!str_contains($haystack, strtolower($search))) {
                        continue;
                    }
                }
                $aggregated[$batchPoolKey] = [
                    'product_id' => $pSrc['product_id'],
                    'item_code' => $pSrc['item_code'],
                    'item_title' => $pSrc['item_title'],
                    'batch_no' => $pSrc['batch_no'],
                    'norm_batch' => strtoupper(trim((string) $pSrc['batch_no'])),
                    'category_name' => $pSrc['category_name'],
                    'tax_title' => $pSrc['tax_title'],
                    'is_third' => $pSrc['is_third'],
                    'sale_gst_rate' => 0.0,
                    'sale_qty' => 0.0,
                    'sale_amount' => 0.0,
                    'sale_r_disc' => 0.0,
                    'sale_s_disc' => 0.0,
                    'sale_s_tax' => 0.0,
                    'sale_mrp' => 0.0,
                    'sale_urc' => 0.0,
                    'sale_exc' => 0.0,
                    'sale_adv' => 0.0,
                    'pur_r_disc' => $pSrc['r_disc'],
                    'pur_s_disc' => $pSrc['s_disc'],
                    'pur_s_tax' => $pSrc['s_tax'],
                    'pur_mrp' => $pSrc['mrp'],
                    'pur_urc' => $pSrc['urc'],
                    'pur_exc' => $pSrc['exc'],
                    'pur_adv' => $pSrc['adv'],
                    'pur_is_third' => $pSrc['is_third'],
                    'pur_gst_rate' => $pSrc['gst_pct'],
                    'sale_ids' => [],
                    'misc_activity' => 0.0,
                ];
            }
        }

        // Classify rows into Tax Groups
        $groupedRows = [];
        $saleIdsInRange = [];
        $totalMiscActivities = 0.0;
        foreach ($aggregated as $row) {
            [$baseGroup, $sortOrder, $groupLabel] = $this->classifyComparisonTaxGroup($row, $groupMode);
            if ($taxGroupFilter && $taxGroupFilter !== 'all' && $baseGroup !== $taxGroupFilter) {
                continue;
            }

            foreach (($row['sale_ids'] ?? []) as $sid => $present) {
                $saleIdsInRange[$sid] = true;
            }
            $totalMiscActivities += (float) ($row['misc_activity'] ?? 0.0);

            if (!isset($groupedRows[$groupLabel])) {
                $groupedRows[$groupLabel] = [
                    'sort_order' => $sortOrder,
                    'group_name' => $groupLabel,
                    'base_group' => $baseGroup,
                    'rows' => [],
                ];
            }

            // Round display values once at row level so Group Totals & Grand Summary sum identically
            $groupedRows[$groupLabel]['rows'][] = [
                'item_id' => $row['item_code'] ?: ($row['product_id'] ? str_pad((string) $row['product_id'], 4, '0', STR_PAD_LEFT) : '-'),
                'item_title' => $row['item_title'],
                'batch_no' => $row['batch_no'] ?: '-',
                'sale_qty' => round($row['sale_qty'], 2),
                'sale_amount' => round($row['sale_amount'], 2),
                'sale_r_disc' => round($row['sale_r_disc'], 2),
                'sale_s_disc' => round($row['sale_s_disc'], 2),
                'sale_s_tax' => round($row['sale_s_tax'], 2),
                'sale_mrp' => round($row['sale_mrp'], 2),
                'sale_urc' => round($row['sale_urc'], 2),
                'sale_exc' => round($row['sale_exc'], 2),
                'sale_adv' => round($row['sale_adv'], 2),
                'pur_r_disc' => round($row['pur_r_disc'], 2),
                'pur_s_disc' => round($row['pur_s_disc'], 2),
                'pur_s_tax' => round($row['pur_s_tax'], 2),
                'pur_mrp' => round($row['pur_mrp'], 2),
                'pur_urc' => round($row['pur_urc'], 2),
                'pur_exc' => round($row['pur_exc'], 2),
                'pur_adv' => round($row['pur_adv'], 2),
            ];
        }

        // Sort groups and rows, assign sequential S.No, compute exact Group Totals & Grand Totals
        uasort($groupedRows, function ($a, $b) {
            if ($a['sort_order'] !== $b['sort_order']) {
                return $a['sort_order'] <=> $b['sort_order'];
            }
            return strcmp($a['group_name'], $b['group_name']);
        });

        $sNo = 1;
        $metricKeys = [
            'sale_qty', 'sale_amount', 'sale_r_disc', 'sale_s_disc', 'sale_s_tax', 'sale_mrp', 'sale_urc', 'sale_exc', 'sale_adv',
            'pur_r_disc', 'pur_s_disc', 'pur_s_tax', 'pur_mrp', 'pur_urc', 'pur_exc', 'pur_adv',
        ];
        $grand = array_fill_keys($metricKeys, 0.0);
        $finalGroups = [];

        foreach ($groupedRows as $grp) {
            usort($grp['rows'], fn($a, $b) => strcmp($a['item_id'] . $a['item_title'] . $a['batch_no'], $b['item_id'] . $b['item_title'] . $b['batch_no']));
            $grpTotal = array_fill_keys($metricKeys, 0.0);

            foreach ($grp['rows'] as &$r) {
                $r['s_no'] = $sNo++;
                foreach ($metricKeys as $mk) {
                    $grpTotal[$mk] += $r[$mk];
                    $grand[$mk] += $r[$mk];
                }
            }
            unset($r);

            foreach ($metricKeys as $mk) {
                $grpTotal[$mk] = round($grpTotal[$mk], 2);
            }

            $finalGroups[] = [
                'group_name' => $grp['group_name'],
                'base_group' => $grp['base_group'],
                'rows' => $grp['rows'],
                'totals' => $grpTotal,
            ];
        }

        foreach ($metricKeys as $mk) {
            $grand[$mk] = round($grand[$mk], 2);
        }

        // Sale Return Discounts (Reg + Spl Disc Only Sale Ret.) in period
        $saleReturnDisc = (float) DB::table('sale_returns as sr')
            ->leftJoin('sales as sr_s', 'sr_s.id', '=', 'sr.sale_id')
            ->when($branchFilter !== null, fn($q) => $q->whereRaw('COALESCE(sr.branch_id, sr_s.branch_id) = ?', [$branchFilter]))
            ->when($dateFrom, fn($q) => $q->whereDate('sr.return_date', '>=', $dateFrom))
            ->when($dateTo, fn($q) => $q->whereDate('sr.return_date', '<=', $dateTo))
            ->selectRaw('COALESCE(SUM(CASE WHEN (COALESCE(sr.total_reg_discount,0) + COALESCE(sr.total_sp_discount,0)) > 0 THEN (COALESCE(sr.total_reg_discount,0) + COALESCE(sr.total_sp_discount,0)) ELSE COALESCE(sr.item_discount,0) END), 0) as ret_disc')
            ->value('ret_disc');

        // Misc Sale Activities (trade_activity from items + extra invoice discount from included sales)
        $extraOrderDisc = !empty($saleIdsInRange)
            ? (float) DB::table('sales')->whereIn('id', array_keys($saleIdsInRange))->sum('total_extradiscount')
            : 0.0;
        $miscActivities = round($totalMiscActivities + $extraOrderDisc, 2);

        // Total Operating Expenses in period
        $expV1 = (float) DB::table('expense_vouchers')
            ->when($branchFilter !== null, fn($q) => $q->where('branch_id', $branchFilter))
            ->when($dateFrom, fn($q) => $q->whereDate('entry_date', '>=', $dateFrom))
            ->when($dateTo, fn($q) => $q->whereDate('entry_date', '<=', $dateTo))
            ->sum('total_amount');
        $expV2 = (float) DB::table('voucher_masters')
            ->where('voucher_type', 'expense')
            ->when($branchFilter !== null, fn($q) => $q->where('branch_id', $branchFilter))
            ->when($dateFrom, fn($q) => $q->whereDate('date', '>=', $dateFrom))
            ->when($dateTo, fn($q) => $q->whereDate('date', '<=', $dateTo))
            ->sum('total_amount');
        $totalExpenses = round($expV1 + $expV2, 2);

        $summary = [
            'sale_qty' => $grand['sale_qty'],
            'sale_amount' => $grand['sale_amount'],
            'reg_disc' => ['sale' => $grand['sale_r_disc'], 'purchase' => $grand['pur_r_disc'], 'diff' => round($grand['pur_r_disc'] - $grand['sale_r_disc'], 2)],
            'spl_disc' => ['sale' => $grand['sale_s_disc'], 'purchase' => $grand['pur_s_disc'], 'diff' => round($grand['pur_s_disc'] - $grand['sale_s_disc'], 2)],
            'sale_ret_disc' => ['sale' => round($saleReturnDisc, 2), 'purchase' => 0.0, 'diff' => round(-$saleReturnDisc, 2)],
            'gst_tax' => ['sale' => $grand['sale_s_tax'], 'purchase' => $grand['pur_s_tax'], 'diff' => round($grand['pur_s_tax'] - $grand['sale_s_tax'], 2)],
            'mrp' => ['sale' => $grand['sale_mrp'], 'purchase' => $grand['pur_mrp'], 'diff' => round($grand['pur_mrp'] - $grand['sale_mrp'], 2)],
            'urc' => ['sale' => $grand['sale_urc'], 'purchase' => $grand['pur_urc'], 'diff' => round($grand['pur_urc'] - $grand['sale_urc'], 2)],
            'exc_duty' => ['sale' => $grand['sale_exc'], 'purchase' => $grand['pur_exc'], 'diff' => round($grand['pur_exc'] - $grand['sale_exc'], 2)],
            'adv_tax' => ['sale' => $grand['sale_adv'], 'purchase' => $grand['pur_adv'], 'diff' => round($grand['pur_adv'] - $grand['sale_adv'], 2)],
            'misc_activities' => ['sale' => $miscActivities, 'purchase' => 0.0, 'diff' => round($miscActivities, 2)],
            'total_expenses' => ['sale' => $totalExpenses, 'purchase' => 0.0, 'diff' => round($totalExpenses, 2)],
        ];

        $companyName = \App\Models\Setting::get('company_name', config('app.name', 'MS SALEEM & CO'));
        if ($branchFilter !== null) {
            $bName = \App\Models\Branch::where('id', $branchFilter)->value('name');
            if ($bName) {
                $companyName .= ' (' . $bName . ')';
            }
        }

        return response()->json([
            'meta' => [
                'company_name' => $companyName,
                'date_from' => $dateFrom ? date('d/m/Y', strtotime($dateFrom)) : 'All',
                'date_to' => $dateTo ? date('d/m/Y', strtotime($dateTo)) : 'All',
                'printed_at' => now()->format('d/m/Y h:i:sa'),
                'comparison_mode' => $comparisonMode,
                'total_items' => $sNo - 1,
            ],
            'groups' => $finalGroups,
            'grand' => $grand,
            'summary' => $summary,
        ]);
    }

    /**
     * Build per-batch and per-product weighted-average Purchase metrics pool.
     */
    private function buildPurchaseComparisonPools(?int $branchFilter, ?string $dateFrom, ?string $dateTo, string $comparisonMode): array
    {
        $query = DB::table('purchase_items as pi')
            ->join('purchases as p', 'p.id', '=', 'pi.purchase_id')
            ->leftJoin('products as prod', 'prod.id', '=', 'pi.product_id')
            ->leftJoin('categories as cat', 'cat.id', '=', 'prod.category_id')
            ->leftJoin('tax_types as tt', 'tt.id', '=', DB::raw('COALESCE(pi.tax_type_id, prod.tax_type_id)'))
            ->whereNull('p.deleted_at')
            ->whereIn('p.status_purchase', ['approved', 'posted', 'Returned', 'Partial'])
            ->when($branchFilter !== null, fn($q) => $q->where('p.branch_id', $branchFilter));

        if ($comparisonMode === 'period_totals') {
            $query->when($dateFrom, fn($q) => $q->whereDate('p.purchase_date', '>=', $dateFrom))
                  ->when($dateTo, fn($q) => $q->whereDate('p.purchase_date', '<=', $dateTo));
        } elseif ($dateTo) {
            $query->whereDate('p.purchase_date', '<=', $dateTo);
        }

        $rows = $query->select(
            'pi.product_id',
            'prod.item_code',
            'prod.item_name',
            'prod.category_id',
            'prod.pieces_per_box as prod_ppb',
            'prod.is_third_schedule as prod_is_third',
            'pi.color as variant_color',
            'pi.batch_no',
            'pi.qty',
            'pi.unit',
            'pi.pieces_per_box',
            'pi.size_mode',
            'pi.boxes_qty',
            'pi.loose_qty',
            'pi.trade_value',
            'pi.price',
            'pi.item_discount',
            'pi.our_disc_amount',
            'pi.customer_disc_amount',
            'pi.custom_disc_breakdown',
            'pi.is_third_schedule as pi_is_third',
            'pi.gst_percent',
            'pi.gst_amount',
            'pi.sales_tax_on_retail',
            'pi.sales_tax_on_trade',
            'pi.wht_amount as item_wht_amount',
            'pi.wht_percent as item_wht_percent',
            'pi.line_total',
            'p.subtotal as pur_subtotal',
            'p.discount as pur_discount',
            'p.total_value_after_discount',
            'p.total_gst',
            'p.wht_percent as pur_wht_percent',
            'p.wht_amount as pur_wht_amount',
            'cat.name as category_name',
            'tt.title as tax_title',
            'tt.tax_applied_on',
            'tt.mrp_tax_active'
        )->get();

        $byBatch = [];
        $byProduct = [];

        foreach ($rows as $r) {
            $pid = (int) ($r->product_id ?? 0);
            if ($pid <= 0) {
                continue;
            }

            // Exact base-unit pieces purchased
            $ppb = (float) ($r->pieces_per_box > 0 ? $r->pieces_per_box : ($r->prod_ppb > 0 ? $r->prod_ppb : 1));
            if ($ppb <= 0) $ppb = 1.0;

            $u = strtolower(trim((string) ($r->unit ?? '')));
            $isPiece = in_array($u, ['pcs', 'pc', 'piece', 'pieces']);
            $isCarton = in_array($u, ['carton', 'ctn', 'box', 'bandal', 'bundal', 'bndl'])
                || (!$isPiece && in_array($r->size_mode, ['by_cartons', 'by_bandal']));

            if (in_array($u, ['gm', 'g', 'gram', 'grams'])) {
                $pieces = ((float) $r->qty) / 1000.0;
            } elseif ($isPiece) {
                $pieces = (float) $r->qty;
            } elseif ($isCarton) {
                if ($r->boxes_qty > 0 || $r->loose_qty > 0) {
                    $pieces = ((int) $r->boxes_qty * $ppb) + (int) $r->loose_qty;
                } else {
                    [$b, $l] = PurchaseController::parseCartonQty($r->qty);
                    $pieces = ($b * $ppb) + $l;
                }
            } else {
                $pieces = (float) $r->qty;
            }

            if ($pieces <= 0) {
                continue;
            }

            $grossTp = (float) ($r->trade_value > 0 ? $r->trade_value : ((float) $r->price * (float) $r->qty));
            $purRDisc = (float) ($r->our_disc_amount ?? 0);
            $custDisc = (float) ($r->customer_disc_amount ?? 0);
            $customArr = is_string($r->custom_disc_breakdown) ? (json_decode($r->custom_disc_breakdown, true) ?: []) : [];
            $claimsDisc = 0.0;
            foreach ($customArr as $cb) {
                $claimsDisc += (float) ($cb['amount'] ?? 0);
            }
            $purSDisc = $custDisc + $claimsDisc;

            if ($purRDisc <= 0 && $purSDisc <= 0 && (float) ($r->item_discount ?? 0) > 0) {
                $purRDisc = (float) $r->item_discount;
            }

            // Include pro-rated order-level additional discount if set on header
            if ((float) ($r->pur_discount ?? 0) > 0 && (float) ($r->pur_subtotal ?? 0) > 0) {
                $purRDisc += ((float) $r->line_total / (float) $r->pur_subtotal) * (float) $r->pur_discount;
            }

            $rawTaxTitle = strtoupper(trim((string) ($r->tax_title ?? '')));
            $isNonThird = str_contains($rawTaxTitle, 'NON THIRD') || str_contains($rawTaxTitle, 'NON-THIRD') || str_contains($rawTaxTitle, 'NON 3RD');
            $isPurThird = !$isNonThird && (
                (bool) ($r->pi_is_third ?? false)
                || (bool) ($r->prod_is_third ?? false)
                || ($r->tax_applied_on === 'retail_value')
                || (bool) ($r->mrp_tax_active ?? false)
                || str_contains($rawTaxTitle, 'THIRD SCHEDULE')
                || str_contains($rawTaxTitle, '3RD SCHEDULE')
                || (float) ($r->sales_tax_on_retail ?? 0) > 0
            );

            $purMrp = $isPurThird ? (float) ($r->sales_tax_on_retail > 0 ? $r->sales_tax_on_retail : ($r->gst_amount ?? 0)) : 0.0;
            $purSt = !$isPurThird ? (float) ($r->sales_tax_on_trade > 0 ? $r->sales_tax_on_trade : ($r->gst_amount ?? 0)) : 0.0;
            $totalTax = $purMrp + $purSt;

            $beforeWht = max(0, $grossTp - $purRDisc - $purSDisc) + $totalTax;
            $purAdv = 0.0;
            if ((float) ($r->item_wht_amount ?? 0) > 0) {
                $purAdv = (float) $r->item_wht_amount;
            } elseif ((float) ($r->item_wht_percent ?? 0) > 0) {
                $purAdv = round($beforeWht * ((float) $r->item_wht_percent / 100.0), 2);
            } else {
                $purBeforeWht = (float) ($r->total_value_after_discount ?? 0) + (float) ($r->total_gst ?? 0);
                if ((float) ($r->pur_wht_amount ?? 0) > 0 && $purBeforeWht > 0) {
                    $purAdv = ((float) $r->line_total / $purBeforeWht) * (float) $r->pur_wht_amount;
                } elseif ((float) ($r->pur_wht_percent ?? 0) > 0) {
                    $purAdv = round($beforeWht * ((float) $r->pur_wht_percent / 100.0), 2);
                }
            }

            $rawBatch = trim((string) ($r->batch_no ?? ''));
            $normBatch = strtoupper($rawBatch);
            $batchPoolKey = $pid . '|' . $normBatch;
            $itemCode = trim((string) ($r->item_code ?? '')) ?: str_pad((string) $pid, 4, '0', STR_PAD_LEFT);
            $title = $this->resolveComparisonItemTitle($r->item_name ?: 'Item', $r->variant_color);

            if (!isset($byBatch[$batchPoolKey])) {
                $byBatch[$batchPoolKey] = [
                    'product_id' => $pid,
                    'item_code' => $itemCode,
                    'item_title' => $title,
                    'batch_no' => $rawBatch ?: '-',
                    'category_id' => (int) ($r->category_id ?? 0),
                    'category_name' => trim((string) ($r->category_name ?? '')),
                    'tax_title' => $rawTaxTitle,
                    'is_third' => $isPurThird,
                    'gst_pct' => (float) ($r->gst_percent ?? 0),
                    'pieces' => 0.0,
                    'r_disc' => 0.0,
                    's_disc' => 0.0,
                    's_tax' => 0.0,
                    'mrp' => 0.0,
                    'urc' => 0.0,
                    'exc' => 0.0,
                    'adv' => 0.0,
                ];
            }
            $byBatch[$batchPoolKey]['pieces'] += $pieces;
            $byBatch[$batchPoolKey]['r_disc'] += $purRDisc;
            $byBatch[$batchPoolKey]['s_disc'] += $purSDisc;
            $byBatch[$batchPoolKey]['s_tax'] += $purSt;
            $byBatch[$batchPoolKey]['mrp'] += $purMrp;
            $byBatch[$batchPoolKey]['adv'] += $purAdv;

            if (!isset($byProduct[$pid])) {
                $byProduct[$pid] = [
                    'is_third' => $isPurThird,
                    'gst_pct' => (float) ($r->gst_percent ?? 0),
                    'pieces' => 0.0,
                    'r_disc' => 0.0,
                    's_disc' => 0.0,
                    's_tax' => 0.0,
                    'mrp' => 0.0,
                    'urc' => 0.0,
                    'exc' => 0.0,
                    'adv' => 0.0,
                ];
            }
            $byProduct[$pid]['pieces'] += $pieces;
            $byProduct[$pid]['r_disc'] += $purRDisc;
            $byProduct[$pid]['s_disc'] += $purSDisc;
            $byProduct[$pid]['s_tax'] += $purSt;
            $byProduct[$pid]['mrp'] += $purMrp;
            $byProduct[$pid]['adv'] += $purAdv;
        }

        return [
            'by_batch' => $byBatch,
            'by_product' => $byProduct,
        ];
    }

    /**
     * Resolve display item title with variant suffix if distinct from base item name.
     */
    private function resolveComparisonItemTitle(string $baseName, ?string $variantColor): string
    {
        if (empty($variantColor)) {
            return $baseName;
        }
        $decoded = base64_decode($variantColor, true);
        $vData = ($decoded !== false) ? json_decode($decoded, true) : null;
        if (empty($vData) || !is_array($vData)) {
            $vData = json_decode($variantColor, true);
        }
        if (!empty($vData) && is_array($vData)) {
            $vName = trim((string) ($vData['name'] ?? ($vData['variant_name'] ?? '')));
            if ($vName !== '' && strcasecmp($vName, $baseName) !== 0) {
                return stripos($vName, $baseName) !== false ? $vName : ($baseName . ' — ' . $vName);
            }
        }
        return $baseName;
    }

    /**
     * Classify item into statutory Tax Group (3RD SCHEDULE, EXEMPT, GOOD AT REDUCED RATE, NON THIRD SCHEDULE).
     */
    private function classifyComparisonTaxGroup(array $row, string $groupMode): array
    {
        $rawTitle = strtoupper((string) ($row['tax_title'] ?? ''));
        $isThird = (bool) ($row['is_third'] || $row['pur_is_third'] || $row['sale_mrp'] > 0 || $row['pur_mrp'] > 0);
        $effRate = (float) ($row['sale_gst_rate'] > 0 ? $row['sale_gst_rate'] : ($row['pur_gst_rate'] ?? 0));

        if ($isThird) {
            $baseGroup = '3RD SCHEDULE';
            $sortOrder = 1;
        } elseif (
            str_contains($rawTitle, 'EXEMPT')
            || ($row['sale_s_tax'] <= 0 && $row['pur_s_tax'] <= 0 && $row['sale_mrp'] <= 0 && $row['pur_mrp'] <= 0 && $effRate == 0.0)
        ) {
            $baseGroup = 'EXEMPT';
            $sortOrder = 2;
        } elseif (str_contains($rawTitle, 'REDUCED') || ($effRate > 0 && $effRate < 18.0)) {
            $baseGroup = 'GOOD AT REDUCED RATE';
            $sortOrder = 3;
        } else {
            $baseGroup = 'NON THIRD SCHEDULE';
            $sortOrder = 4;
        }

        $label = $baseGroup;
        if ($groupMode === 'tax_and_category' && !empty($row['category_name'])) {
            $label .= ' (' . strtoupper($row['category_name']) . ')';
        }

        return [$baseGroup, $sortOrder, $label];
    }

    public function recovery_report()
    {
        return view('admin_panel.reporting.recovery_report');
    }

    private function getBranchScopeId(): ?int
    {
        $user = auth()->user();
        if ($user && $user->isSuperAdmin()) {
            return null;
        }
        $effectiveBranchId = $user && method_exists($user, 'getEffectiveBranchId')
            ? $user->getEffectiveBranchId()
            : ($user->branch_id ?? null);
        return $effectiveBranchId ?: -1;
    }

    public function fetch_recovery(Request $request)
    {
        $branchId = $this->getBranchScopeId();
        $startDate = $request->start_date ?: '2000-01-01';
        $endDate = $request->end_date ?: date('Y-m-d');
        $dateEndParams = $endDate . ' 23:59:59';
        
        $balanceService = app(\App\Services\BalanceService::class);
        $custQuery = DB::table('customers')
            ->when($branchId !== null, fn($q) => $q->where('branch_id', $branchId))
            ->orderBy('customer_name');
        if ($request->province && $request->province !== 'all') {
            $custQuery->where('province', $request->province);
        }
        if ($request->city && $request->city !== 'all') {
            $custQuery->where('city', $request->city);
        }
        if ($request->area && $request->area !== 'all') {
            $custQuery->where('area', $request->area);
        }
        $customers = $custQuery->get();
        
        $rows = [];
        $totalOpening = 0;
        $totalSales = 0;
        $totalReceived = 0;
        $totalFinal = 0;

        foreach ($customers as $index => $c) {
            $initialOpening = (float) ($c->opening_balance ?? 0);

            $priorStats = DB::table('journal_entries')
                ->where('party_type', \App\Models\Customer::class)
                ->where('party_id', $c->id)
                ->where('entry_date', '<', $startDate)
                ->where('description', 'NOT LIKE', 'Opening Balance%')
                ->selectRaw('COALESCE(SUM(debit), 0) as debits, COALESCE(SUM(credit), 0) as credits')
                ->first();

            $priorDebits = (float) ($priorStats->debits ?? 0);
            $priorCredits = (float) ($priorStats->credits ?? 0);

            $opening = $initialOpening + $priorDebits - $priorCredits;

            $periodStats = DB::table('journal_entries')
                ->where('party_type', \App\Models\Customer::class)
                ->where('party_id', $c->id)
                ->whereBetween('entry_date', [$startDate, $dateEndParams])
                ->where('description', 'NOT LIKE', 'Opening Balance%')
                ->selectRaw('COALESCE(SUM(debit), 0) as debits, COALESCE(SUM(credit), 0) as credits')
                ->first();

            $sales = (float) ($periodStats->debits ?? 0);
            $received = (float) ($periodStats->credits ?? 0);

            $final = $opening + $sales - $received;

            if (abs($opening) > 0 || abs($sales) > 0 || abs($received) > 0 || abs($final) > 0) {
                $rows[] = [
                    'sr' => count($rows) + 1,
                    'party' => $c->customer_name,
                    'city' => $c->city ?? '',
                    'area' => $c->area ?? '',
                    'opening' => $opening,
                    'sales' => $sales,
                    'received' => $received,
                    'final' => $final
                ];

                $totalOpening += $opening;
                $totalSales += $sales;
                $totalReceived += $received;
                $totalFinal += $final;
            }
        }

        return response()->json([
            'date_range' => date('d-m-Y', strtotime($startDate)) . ' to ' . date('d-m-Y', strtotime($endDate)),
            'rows' => $rows,
            'totals' => [
                'opening' => $totalOpening,
                'sales' => $totalSales,
                'received' => $totalReceived,
                'final' => $totalFinal
            ]
        ]);
    }

    public function payable_report()
    {
        return view('admin_panel.reporting.payable_report');
    }

    public function fetch_payable(Request $request)
    {
        $branchId = $this->getBranchScopeId();
        $startDate = $request->start_date ?: '2000-01-01';
        $endDate = $request->end_date ?: date('Y-m-d');
        $dateEndParams = $endDate . ' 23:59:59';
        
        $balanceService = app(\App\Services\BalanceService::class);
        $vendors = DB::table('vendors')
            ->when($branchId !== null, fn($q) => $q->where('branch_id', $branchId))
            ->orderBy('name')
            ->get();
        $apId = $balanceService->getAccountsPayableId();
        
        $rows = [];
        $totalOpening = 0;
        $totalPurchases = 0;
        $totalPaid = 0;
        $totalFinal = 0;

        foreach ($vendors as $v) {
            $initialOpening = (float) ($v->opening_balance ?? 0);

            $priorStats = DB::table('journal_entries')
                ->where('party_type', \App\Models\Vendor::class)
                ->where('party_id', $v->id)
                ->where('entry_date', '<', $startDate)
                ->where('description', 'NOT LIKE', 'Opening Balance%')
                ->selectRaw('COALESCE(SUM(credit), 0) as credits, COALESCE(SUM(debit), 0) as debits')
                ->first();

            $priorCredits = (float) ($priorStats->credits ?? 0);
            $priorDebits = (float) ($priorStats->debits ?? 0);

            $opening = $initialOpening + $priorCredits - $priorDebits;
            
            $purchasesRaw = DB::table('purchases')
                ->whereNull('deleted_at')
                ->where('vendor_id', $v->id)
                ->where('status_purchase', 'approved')
                ->whereBetween('purchase_date', [$startDate, $endDate])
                ->sum('net_amount');

            $returnsRaw = DB::table('purchase_returns')
                ->where('vendor_id', $v->id)
                ->whereBetween('return_date', [$startDate, $endDate])
                ->sum('net_amount');
            
            $purchases = (float) $purchasesRaw - (float) $returnsRaw;

            $paid = (float) \App\Models\JournalEntry::where('party_type', \App\Models\Vendor::class)
                ->where('party_id', $v->id)
                ->where('account_id', $apId)
                ->whereBetween('entry_date', [$startDate, $dateEndParams])
                ->where('description', 'NOT LIKE', 'Opening Balance%')
                ->sum('debit');
            
            $final = $opening + $purchases - $paid;

            if (abs($opening) > 0.01 || abs($purchases) > 0.01 || abs($paid) > 0.01 || abs($final) > 0.01) {
                $rows[] = [
                    'sr' => count($rows) + 1,
                    'party' => $v->name,
                    'opening' => $opening,
                    'purchases' => $purchases,
                    'paid' => $paid,
                    'final' => $final
                ];

                $totalOpening += $opening;
                $totalPurchases += $purchases;
                $totalPaid += $paid;
                $totalFinal += $final;
            }
        }

        return response()->json([
            'date_range' => date('d-m-Y', strtotime($startDate)) . ' to ' . date('d-m-Y', strtotime($endDate)),
            'rows' => $rows,
            'totals' => [
                'opening' => $totalOpening,
                'purchases' => $totalPurchases,
                'paid' => $totalPaid,
                'final' => $totalFinal
            ]
        ]);
    }

    public function parties_balance_report()
    {
        $zones = \App\Models\Zone::orderBy('zone', 'asc')->get();
        return view('admin_panel.reporting.parties_balance_report', compact('zones'));
    }

    public function fetch_parties_balance(Request $request)
    {
        $user = auth()->user();
        $isSuperAdmin = $user && $user->isSuperAdmin();
        $effectiveBranchId = $user && method_exists($user, 'getEffectiveBranchId')
            ? $user->getEffectiveBranchId()
            : ($user->branch_id ?? null);
        $branchId = $isSuperAdmin ? null : ($effectiveBranchId ?: -1);

        $reportType = $request->report_type ?: 'BOTH'; // RECEIVABLE, PAYABLE, BOTH
        $showZero = $request->show_zero == 'true';
        $searchParty = $request->party_name;
        $searchMobile = $request->mobile;
        $searchZone = $request->zone;
        $searchAddress = $request->address;
        
        $balanceService = app(\App\Services\BalanceService::class);
        $apId = $balanceService->getAccountsPayableId();
        
        $parties = [];
        
        // Fetch Customers in 1 Batch Query
        if ($reportType == 'BOTH' || $reportType == 'RECEIVABLE') {
            $custBalances = DB::table('journal_entries')
                ->where('party_type', \App\Models\Customer::class)
                ->when($branchId !== null, fn($q) => $q->where('branch_id', $branchId))
                ->selectRaw('party_id, COALESCE(SUM(debit) - SUM(credit), 0) as balance')
                ->groupBy('party_id')
                ->pluck('balance', 'party_id');

            $customers = DB::table('customers')
                ->leftJoin('zones', 'customers.zone', '=', 'zones.id')
                ->when($branchId !== null, fn($q) => $q->where('customers.branch_id', $branchId))
                ->select('customers.*', 'zones.zone as zone_name')
                ->get();
            foreach ($customers as $c) {
                if ($searchParty && stripos($c->customer_name, $searchParty) === false) continue;
                if ($searchMobile && stripos($c->mobile, $searchMobile) === false) continue;
                if ($searchZone && (string)$c->zone !== (string)$searchZone) continue;
                if ($searchAddress && stripos($c->address, $searchAddress) === false) continue;
                if ($request->province && $request->province !== 'all' && (string)$c->province !== (string)$request->province) continue;
                if ($request->city && $request->city !== 'all' && (string)$c->city !== (string)$request->city) continue;
                if ($request->area && $request->area !== 'all' && (string)$c->area !== (string)$request->area) continue;
                
                $balance = (float) ($custBalances[$c->id] ?? 0);
                $parties[] = [
                    'code' => sprintf("C%04d", $c->id),
                    'title' => $c->customer_name,
                    'mobile' => $c->mobile,
                    'zone' => $c->zone_name,
                    'address' => $c->address,
                    'city' => $c->city ?? '',
                    'area' => $c->area ?? '',
                    'balance' => $balance,
                    'type' => 'customer'
                ];
            }
        }

        // Fetch Vendors in 1 Batch Query
        if (($reportType == 'BOTH' || $reportType == 'PAYABLE') && empty($searchZone)) {
            $vendorBalances = DB::table('journal_entries')
                ->where('party_type', \App\Models\Vendor::class)
                ->where('account_id', $apId)
                ->when($branchId !== null, fn($q) => $q->where('branch_id', $branchId))
                ->selectRaw('party_id, COALESCE(SUM(credit) - SUM(debit), 0) as balance')
                ->groupBy('party_id')
                ->pluck('balance', 'party_id');

            $vendQuery = DB::table('vendors')
                ->when($branchId !== null, fn($q) => $q->where('branch_id', $branchId));
            if ($request->province && $request->province !== 'all') $vendQuery->where('province', $request->province);
            if ($request->city && $request->city !== 'all') $vendQuery->where('city', $request->city);
            if ($request->area && $request->area !== 'all') $vendQuery->where('area', $request->area);
            $vendors = $vendQuery->get();
            foreach ($vendors as $v) {
                if ($searchParty && stripos($v->name, $searchParty) === false) continue;
                if ($searchMobile && stripos($v->phone, $searchMobile) === false) continue;
                if ($searchAddress && stripos($v->address, $searchAddress) === false) continue;
                if ($request->province && $request->province !== 'all' && (string)$v->province !== (string)$request->province) continue;
                if ($request->city && $request->city !== 'all' && (string)$v->city !== (string)$request->city) continue;
                if ($request->area && $request->area !== 'all' && (string)$v->area !== (string)$request->area) continue;
                
                $balance = (float) ($vendorBalances[$v->id] ?? 0);
                $parties[] = [
                    'code' => sprintf("V%04d", $v->id),
                    'title' => $v->name,
                    'mobile' => $v->phone,
                    'zone' => '-',
                    'address' => $v->address,
                    'city' => $v->city ?? '',
                    'area' => $v->area ?? '',
                    'balance' => -$balance,
                    'type' => 'vendor'
                ];
            }
        }

        $rows = [];
        $totalReceivable = 0;
        $totalPayable = 0;
        $sr = 1;

        foreach ($parties as $p) {
            $bal = $p['balance'];
            
            $receivable = 0;
            $payable = 0;

            if ($bal > 0) {
                $receivable = $bal;
            } elseif ($bal < 0) {
                $payable = abs($bal);
            }

            // Apply strict type filters if there's any overflow
            if ($reportType == 'RECEIVABLE' && $receivable == 0 && !$showZero) continue;
            if ($reportType == 'PAYABLE' && $payable == 0 && !$showZero) continue;
            
            if (!$showZero && $receivable == 0 && $payable == 0) continue;

            $rows[] = [
                'sr' => $sr++,
                'code' => $p['code'],
                'title' => $p['title'],
                'mobile' => $p['mobile'] ?? '-',
                'zone' => $p['zone'] ?? '-',
                'address' => $p['address'] ?? '-',
                'city' => $p['city'] ?? '',
                'area' => $p['area'] ?? '',
                'receivable' => $receivable,
                'payable' => $payable,
                'notes' => ''
            ];

            $totalReceivable += $receivable;
            $totalPayable += $payable;
        }

        return response()->json([
            'rows' => $rows,
            'totals' => [
                'receivable' => $totalReceivable,
                'payable' => $totalPayable
            ]
        ]);
    }
    public function aging_report()
    {
        return view('admin_panel.reporting.aging_report');
    }

    public function fetch_aging(Request $request)
    {
        $type     = $request->type ?: 'receivable'; // receivable | payable
        $asOfDate = $request->as_of_date ?: date('Y-m-d');
        $today    = \Carbon\Carbon::parse($asOfDate);

        $balanceService = app(\App\Services\BalanceService::class);

        $rows = [];
        $grandTotal     = 0;
        $grandCurrent   = 0;
        $grand15        = 0;
        $grand30        = 0;
        $grand45        = 0;
        $grand60        = 0;
        $grand75        = 0;
        $grand90plus    = 0;

        if ($type === 'receivable') {
            // Customer Aging: Each Sale invoice outstanding
            $custQuery = DB::table('customers');
            if ($request->province && $request->province !== 'all') $custQuery->where('province', $request->province);
            if ($request->city && $request->city !== 'all') $custQuery->where('city', $request->city);
            if ($request->area && $request->area !== 'all') $custQuery->where('area', $request->area);
            $customers = $custQuery->get();

            foreach ($customers as $c) {
                $totalBalance = $balanceService->getCustomerBalance($c->id);
                if ($totalBalance <= 0) continue; // skip if no balance

                // Get all sale invoices for this customer
                $invoices = DB::table('sales')
                    ->where('customer_id', $c->id)
                    ->where('created_at', '<=', $asOfDate . ' 23:59:59')
                    ->select('id', 'invoice_no', 'total_net', 'created_at')
                    ->orderBy('created_at')
                    ->get();

                // Distribute total balance across invoices by age (FIFO)
                $remaining = $totalBalance;

                $bucket_current = 0;
                $bucket_15 = 0;
                $bucket_30 = 0;
                $bucket_45 = 0;
                $bucket_60 = 0;
                $bucket_75 = 0;
                $bucket_90plus = 0;

                foreach ($invoices as $inv) {
                    if ($remaining <= 0) break;
                    $invAmt  = min((float) $inv->total_net, $remaining);
                    $days    = (int) \Carbon\Carbon::parse($inv->created_at)->diffInDays($today);
                    $remaining -= $invAmt;

                    if ($days == 0)      $bucket_current += $invAmt;
                    elseif ($days <= 15) $bucket_15      += $invAmt;
                    elseif ($days <= 30) $bucket_30      += $invAmt;
                    elseif ($days <= 45) $bucket_45      += $invAmt;
                    elseif ($days <= 60) $bucket_60      += $invAmt;
                    elseif ($days <= 75) $bucket_75      += $invAmt;
                    else                 $bucket_90plus  += $invAmt;
                }

                // Any remaining (from opening balance) goes to 90+
                if ($remaining > 0) $bucket_90plus += $remaining;

                $rows[] = [
                    'name'      => $c->customer_name,
                    'mobile'    => $c->mobile ?? '',
                    'total'     => $totalBalance,
                    'current'   => $bucket_current,
                    '15d'       => $bucket_15,
                    '30d'       => $bucket_30,
                    '45d'       => $bucket_45,
                    '60d'       => $bucket_60,
                    '75d'       => $bucket_75,
                    '90plus'    => $bucket_90plus,
                ];

                $grandTotal   += $totalBalance;
                $grandCurrent += $bucket_current;
                $grand15      += $bucket_15;
                $grand30      += $bucket_30;
                $grand45      += $bucket_45;
                $grand60      += $bucket_60;
                $grand75      += $bucket_75;
                $grand90plus  += $bucket_90plus;
            }
        } else {
            // Vendor Aging (Payable)
            $vendQuery = DB::table('vendors');
            if ($request->province && $request->province !== 'all') $vendQuery->where('province', $request->province);
            if ($request->city && $request->city !== 'all') $vendQuery->where('city', $request->city);
            if ($request->area && $request->area !== 'all') $vendQuery->where('area', $request->area);
            $vendors = $vendQuery->get();

            foreach ($vendors as $v) {
                $totalBalance = $balanceService->getVendorBalance($v->id);
                if ($totalBalance <= 0) continue; // we owe them

                $invoices = DB::table('purchases')
                    ->whereNull('deleted_at')
                    ->where('vendor_id', $v->id)
                    ->where('purchase_date', '<=', $asOfDate)
                    ->where('status_purchase', 'approved')
                    ->select('id', 'invoice_no', 'net_amount', 'purchase_date')
                    ->orderBy('purchase_date')
                    ->get();

                $remaining = $totalBalance;

                $bucket_current = 0;
                $bucket_15 = 0;
                $bucket_30 = 0;
                $bucket_45 = 0;
                $bucket_60 = 0;
                $bucket_75 = 0;
                $bucket_90plus = 0;

                foreach ($invoices as $inv) {
                    if ($remaining <= 0) break;
                    $invAmt  = min((float) $inv->net_amount, $remaining);
                    $days    = (int) \Carbon\Carbon::parse($inv->purchase_date)->diffInDays($today);
                    $remaining -= $invAmt;

                    if ($days == 0)      $bucket_current += $invAmt;
                    elseif ($days <= 15) $bucket_15      += $invAmt;
                    elseif ($days <= 30) $bucket_30      += $invAmt;
                    elseif ($days <= 45) $bucket_45      += $invAmt;
                    elseif ($days <= 60) $bucket_60      += $invAmt;
                    elseif ($days <= 75) $bucket_75      += $invAmt;
                    else                 $bucket_90plus  += $invAmt;
                }

                if ($remaining > 0) $bucket_90plus += $remaining;

                $rows[] = [
                    'name'      => $v->name,
                    'mobile'    => $v->phone ?? '',
                    'total'     => $totalBalance,
                    'current'   => $bucket_current,
                    '15d'       => $bucket_15,
                    '30d'       => $bucket_30,
                    '45d'       => $bucket_45,
                    '60d'       => $bucket_60,
                    '75d'       => $bucket_75,
                    '90plus'    => $bucket_90plus,
                ];

                $grandTotal   += $totalBalance;
                $grandCurrent += $bucket_current;
                $grand15      += $bucket_15;
                $grand30      += $bucket_30;
                $grand45      += $bucket_45;
                $grand60      += $bucket_60;
                $grand75      += $bucket_75;
                $grand90plus  += $bucket_90plus;
            }
        }

        return response()->json([
            'as_of_date' => $today->format('d-M-Y'),
            'rows'       => $rows,
            'totals'     => [
                'total'     => $grandTotal,
                'current'   => $grandCurrent,
                '15d'       => $grand15,
                '30d'       => $grand30,
                '45d'       => $grand45,
                '60d'       => $grand60,
                '75d'       => $grand75,
                '90plus'    => $grand90plus,
            ]
        ]);
    }
    public function executive_report()
    {
        return view('admin_panel.reporting.executive_report');
    }

    public function fetch_executive_report(Request $request)
    {
        $today = date('Y-m-d');
        $startOfMonth = date('Y-m-01');
        $endOfMonth = date('Y-m-t');

        // Sales
        $salesToday = DB::table('sales')->whereDate('created_at', $today)->sum('total_net');
        $salesMonth = DB::table('sales')->whereBetween('created_at', [$startOfMonth . ' 00:00:00', $endOfMonth . ' 23:59:59'])->sum('total_net');

        // Purchases
        $purchasesToday = DB::table('purchases')->whereNull('deleted_at')->whereDate('purchase_date', $today)->sum('net_amount');
        $purchasesMonth = DB::table('purchases')->whereNull('deleted_at')->whereBetween('purchase_date', [$startOfMonth, $endOfMonth])->sum('net_amount');

        // Expenses
        $expensesTodayV1 = DB::table('expense_vouchers')->where('entry_date', $today)->sum('total_amount');
        $expensesTodayV2 = DB::table('voucher_masters')->where('voucher_type', 'expense')->where('date', $today)->sum('total_amount');
        $expensesToday = $expensesTodayV1 + $expensesTodayV2;

        $expensesMonthV1 = DB::table('expense_vouchers')->whereBetween('entry_date', [$startOfMonth, $endOfMonth])->sum('total_amount');
        $expensesMonthV2 = DB::table('voucher_masters')->where('voucher_type', 'expense')->whereBetween('date', [$startOfMonth, $endOfMonth])->sum('total_amount');
        $expensesMonth = $expensesMonthV1 + $expensesMonthV2;

        // Cash & Bank Balances
        $cashAccounts = DB::table('accounts')
            ->join('account_heads', 'accounts.head_id', '=', 'account_heads.id')
            ->where('account_heads.name', 'like', '%Cash%')
            ->select('accounts.title', 'accounts.current_balance')
            ->get();

        $bankAccounts = DB::table('accounts')
            ->join('account_heads', 'accounts.head_id', '=', 'account_heads.id')
            ->where('account_heads.name', 'like', '%Bank%')
            ->select('accounts.title', 'accounts.current_balance')
            ->get();

        $balanceService = app(\App\Services\BalanceService::class);
        
        // Receivables (Customers) in Single Query
        $totalReceivables = DB::table('journal_entries')
            ->where('party_type', \App\Models\Customer::class)
            ->selectRaw('COALESCE(SUM(debit) - SUM(credit), 0) as total')
            ->value('total') ?? 0;

        // Payables (Vendors) in Single Query
        $apId = $balanceService->getAccountsPayableId();
        $totalPayables = DB::table('journal_entries')
            ->where('party_type', \App\Models\Vendor::class)
            ->where('account_id', $apId)
            ->selectRaw('COALESCE(SUM(credit) - SUM(debit), 0) as total')
            ->value('total') ?? 0;

        // Top 10 Customers by Profit
        $custQuery = DB::table('customers');
            if ($request->province && $request->province !== 'all') $custQuery->where('province', $request->province);
            if ($request->city && $request->city !== 'all') $custQuery->where('city', $request->city);
            if ($request->area && $request->area !== 'all') $custQuery->where('area', $request->area);
            $customers = $custQuery->get();
        $customerProfits = [];
        foreach ($customers as $c) {
            $saleStats = DB::table('sale_items')
                ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
                ->join('products', 'products.id', '=', 'sale_items.product_id')
                ->where('sales.customer_id', $c->id)
                ->selectRaw('
                    SUM(sale_items.total) as revenue, 
                    SUM(sale_items.total_pieces * products.purchase_price_per_piece) as cogs
                ')
                ->first();

            $revenue = (float) ($saleStats->revenue ?? 0);
            $cogs = (float) ($saleStats->cogs ?? 0);
            $profit = $revenue - $cogs;

            if ($revenue > 0) {
                $customerProfits[] = [
                    'id' => $c->id,
                    'name' => $c->customer_name,
                    'profit' => $profit,
                    'revenue' => $revenue,
                    'balance' => $balanceService->getCustomerBalance($c->id)
                ];
            }
        }

        // Sort by profit descending
        usort($customerProfits, fn($a, $b) => $b['profit'] <=> $a['profit']);
        $topCustomers = array_slice($customerProfits, 0, 10);

        return response()->json([
            'sales' => [
                'today' => $salesToday,
                'month' => $salesMonth,
            ],
            'purchases' => [
                'today' => $purchasesToday,
                'month' => $purchasesMonth,
            ],
            'expenses' => [
                'today' => $expensesToday,
                'month' => $expensesMonth,
            ],
            'accounts' => [
                'cash' => $cashAccounts,
                'bank' => $bankAccounts,
            ],
            'receivables' => $totalReceivables,
            'payables' => $totalPayables,
            'top_customers' => $topCustomers,
        ]);
    }

    private function getPurchasedQtyAndNetAmount(int $productId, $dateFilter = [], $warehouseId = null, $branchId = null): array
    {
        $query = DB::table('purchase_items')
            ->join('purchases', 'purchases.id', '=', 'purchase_items.purchase_id')
            ->whereNull('purchases.deleted_at')
            ->where('purchase_items.product_id', $productId)
            ->whereIn('purchases.status_purchase', ['approved', 'posted', 'Returned', 'Partial']);

        if ($branchId !== null) {
            $query->where('purchases.branch_id', $branchId);
        }
        if ($warehouseId && $warehouseId !== 'all') {
            $query->where('purchases.warehouse_id', $warehouseId);
        }

        if (is_array($dateFilter) && !empty($dateFilter)) {
            if (isset($dateFilter['before'])) {
                $query->where('purchases.purchase_date', '<=', $dateFilter['before']);
            }
            if (isset($dateFilter['from']) && !empty($dateFilter['from'])) {
                $query->whereDate('purchases.created_at', '>=', $dateFilter['from']);
            }
            if (isset($dateFilter['to']) && !empty($dateFilter['to'])) {
                $query->whereDate('purchases.created_at', '<=', $dateFilter['to']);
            }
        }

        // Stock Cost = Gross Trade Price (TP) - Own Margin (Dist Disc%) + Purchase Tax (GST/MRP/Red) + Adv Tax (0.1%)
        $result = $query->select(DB::raw("
            COALESCE(SUM(
                CASE
                    WHEN (COALESCE(purchase_items.boxes_qty, 0) > 0 OR COALESCE(purchase_items.loose_qty, 0) > 0)
                    THEN (COALESCE(purchase_items.boxes_qty, 0) * COALESCE(NULLIF(purchase_items.pieces_per_box, 0), 1)) + COALESCE(purchase_items.loose_qty, 0)
                    WHEN LOWER(purchase_items.unit) IN ('carton', 'ctn', 'box', 'bandal', 'bundal', 'bndl')
                    THEN purchase_items.qty * COALESCE(NULLIF(purchase_items.pieces_per_box, 0), 1)
                    WHEN LOWER(purchase_items.unit) IN ('gm', 'g')
                    THEN purchase_items.qty / 1000.0
                    ELSE purchase_items.qty
                END
            ), 0) as total_qty,
            COALESCE(SUM(
                (
                    GREATEST(0, COALESCE(NULLIF(purchase_items.trade_value, 0), purchase_items.price * purchase_items.qty)
                        - CASE
                            WHEN COALESCE(purchase_items.our_disc_amount, 0) > 0 THEN purchase_items.our_disc_amount
                            WHEN COALESCE(purchase_items.customer_disc_amount, 0) <= 0
                                 AND (purchase_items.custom_disc_breakdown IS NULL OR purchase_items.custom_disc_breakdown = '' OR purchase_items.custom_disc_breakdown = '[]')
                            THEN COALESCE(purchase_items.item_discount, 0)
                            ELSE 0
                          END
                    )
                    + COALESCE(NULLIF(purchase_items.sales_tax_on_retail, 0), NULLIF(purchase_items.sales_tax_on_trade, 0), purchase_items.gst_amount, 0)
                )
                + CASE
                    WHEN COALESCE(purchase_items.wht_amount, 0) > 0 THEN purchase_items.wht_amount
                    ELSE (
                        GREATEST(0, COALESCE(NULLIF(purchase_items.trade_value, 0), purchase_items.price * purchase_items.qty)
                            - CASE
                                WHEN COALESCE(purchase_items.our_disc_amount, 0) > 0 THEN purchase_items.our_disc_amount
                                WHEN COALESCE(purchase_items.customer_disc_amount, 0) <= 0
                                     AND (purchase_items.custom_disc_breakdown IS NULL OR purchase_items.custom_disc_breakdown = '' OR purchase_items.custom_disc_breakdown = '[]')
                                THEN COALESCE(purchase_items.item_discount, 0)
                                ELSE 0
                              END
                        )
                        + COALESCE(NULLIF(purchase_items.sales_tax_on_retail, 0), NULLIF(purchase_items.sales_tax_on_trade, 0), purchase_items.gst_amount, 0)
                    ) * (COALESCE(NULLIF(purchase_items.wht_percent, 0), purchases.wht_percent, 0) / 100.0)
                  END
            ), 0) as total_net_amount
        "))->first();

        return [(float) $result->total_qty, (float) $result->total_net_amount];
    }

    /**
     * Match a sale item to a specific variant based on size and color stored in color field.
     */
    private function matchSaleItemToVariant($saleItem, $variant)
    {
        $itemColor = $saleItem->color;
        if (empty($itemColor)) {
            return false;
        }

        $itemVariant = [];
        $b64Decoded = base64_decode($itemColor, true);
        if ($b64Decoded !== false) {
            $json = json_decode($b64Decoded, true);
            if (is_array($json)) {
                $itemVariant = $json;
            }
        }
        if (empty($itemVariant)) {
            $json = json_decode($itemColor, true);
            if (is_array($json)) {
                $itemVariant = $json;
            }
        }

        if (empty($itemVariant)) {
            // Simple string comparison
            return strtolower(trim($itemColor)) === strtolower(trim($variant['color'] ?? ''));
        }

        // 1. Primary differentiator: Variant Name (if both sides have variant names, they MUST match)
        $vName = strtolower(trim($variant['name'] ?? ''));
        $itemVName = strtolower(trim($itemVariant['name'] ?? ''));
        if ($vName !== '' && $itemVName !== '') {
            if ($vName !== $itemVName) {
                return false;
            }
        }

        // 2. Compare conversion factors if present (e.g., 1 vs 12 vs 36)
        if (isset($variant['conv_factor']) && isset($itemVariant['conv_factor'])) {
            $vConv = (float) $variant['conv_factor'];
            $itemConv = (float) $itemVariant['conv_factor'];
            if ($vConv > 0 && $itemConv > 0 && abs($vConv - $itemConv) > 0.0001) {
                return false;
            }
        }

        // 3. Compare base variant status if present
        if (isset($variant['is_base_variant']) && isset($itemVariant['is_base_variant'])) {
            $vIsBase = (int) $variant['is_base_variant'];
            $itemIsBase = (int) $itemVariant['is_base_variant'];
            if ($vIsBase !== $itemIsBase) {
                return false;
            }
        }

        // 4. Compare unit names if present
        $vUnit = strtolower(trim($variant['unit'] ?? ''));
        $itemUnit = strtolower(trim($itemVariant['unit'] ?? ''));
        if (!empty($vUnit) && !empty($itemUnit) && $vUnit !== $itemUnit) {
            return false;
        }

        // 5. Compare color and size
        $vColor = strtolower(trim($variant['color'] ?? '-'));
        $vSize = strtolower(trim($variant['size'] ?? '-'));
        $itemVColor = strtolower(trim($itemVariant['color'] ?? ($itemVariant['color_val'] ?? '-')));
        $itemVSize = strtolower(trim($itemVariant['size'] ?? ($itemVariant['size_val'] ?? '-')));

        if ($vColor === '') $vColor = '-';
        if ($vSize === '') $vSize = '-';
        if ($itemVColor === '') $itemVColor = '-';
        if ($itemVSize === '') $itemVSize = '-';

        if ($vColor !== $itemVColor || $vSize !== $itemVSize) {
            return false;
        }

        // 6. Compare unique barcodes if present on both sides and different
        $vBarcode = trim($variant['barcode'] ?? '');
        $itemBarcode = trim($itemVariant['barcode'] ?? '');
        if (!empty($vBarcode) && !empty($itemBarcode) && $vBarcode !== $itemBarcode) {
            return false;
        }

        return true;
    }

    /**
     * Match a stock adjustment note to a specific variant based on size and color.
     */
    private function matchAdjustmentToVariant($adjItem, $variant)
    {
        if (isset($adjItem->ref_type) && in_array($adjItem->ref_type, ['INIT', 'OPENING_STOCK'])) {
            return false;
        }

        $note = strtolower($adjItem->note ?? '');
        if (empty($note) || $note === 'initial stock' || str_contains($note, 'opening stock')) {
            return false;
        }

        $vSize  = strtolower(trim($variant['size'] ?? '-'));
        $vColor = strtolower(trim($variant['color'] ?? '-'));
        $vName  = strtolower(trim($variant['name'] ?? ''));

        $sizeMatch = true;
        if ($vSize !== '-' && !empty($vSize)) {
            $pattern = '/\b' . preg_quote($vSize, '/') . '\b/i';
            $sizeMatch = preg_match($pattern, $note) === 1;
        }

        $colorMatch = true;
        if ($vColor !== '-' && !empty($vColor)) {
            $pattern = '/\b' . preg_quote($vColor, '/') . '\b/i';
            $colorMatch = preg_match($pattern, $note) === 1;
        }

        return $sizeMatch && $colorMatch;
    }

    /**
     * Product Sale Customer Wise Report View
     */
    public function product_sale_customer_wise_report(Request $request)
    {
        $customers  = \App\Models\Customer::orderBy('customer_name')->get();
        $products   = \App\Models\Product::orderBy('item_name')->get();
        $categories = \App\Models\Category::orderBy('name')->get();
        $brands     = \App\Models\Brand::orderBy('name')->get();

        return view('admin_panel.reporting.product_sale_customer_wise_report', compact('customers', 'products', 'categories', 'brands'));
    }

    /**
     * Fetch Product Sale Customer Wise Report Data (AJAX with Multi-Select)
     */
    public function fetchProductSaleCustomerWise(Request $request)
    {
        $branchId = $this->getBranchScopeId();
        $fromDate = $request->from_date;
        $toDate   = $request->to_date;

        // Normalize filters into arrays for Multi-Select support
        $customerIds = is_array($request->customer_id) ? $request->customer_id : ($request->customer_id && $request->customer_id !== 'all' ? [$request->customer_id] : []);
        $productIds  = is_array($request->product_id) ? $request->product_id : ($request->product_id && $request->product_id !== 'all' ? [$request->product_id] : []);
        $categoryIds = is_array($request->category_id) ? $request->category_id : ($request->category_id && $request->category_id !== 'all' ? [$request->category_id] : []);
        $brandIds    = is_array($request->brand_id) ? $request->brand_id : ($request->brand_id && $request->brand_id !== 'all' ? [$request->brand_id] : []);

        // Filter out 'all' values
        $customerIds = array_filter($customerIds, fn($v) => $v !== 'all' && !empty($v));
        $productIds  = array_filter($productIds, fn($v) => $v !== 'all' && !empty($v));
        $categoryIds = array_filter($categoryIds, fn($v) => $v !== 'all' && !empty($v));
        $brandIds    = array_filter($brandIds, fn($v) => $v !== 'all' && !empty($v));

        // 1. Query Sales Items
        $salesQuery = DB::table('sale_items')
            ->join('sales', 'sale_items.sale_id', '=', 'sales.id')
            ->leftJoin('customers', 'sales.customer_id', '=', 'customers.id')
            ->leftJoin('products', 'sale_items.product_id', '=', 'products.id')
            ->leftJoin('brands', 'products.brand_id', '=', 'brands.id')
            ->leftJoin('categories', 'products.category_id', '=', 'categories.id')
            ->select(
                'sales.customer_id',
                DB::raw("COALESCE(customers.customer_name, 'Walking Customer') as customer_name"),
                DB::raw("COALESCE(customers.customer_id, 'N/A') as customer_code"),
                'customers.mobile as customer_mobile',
                'customers.province as customer_province',
                'customers.city as customer_city',
                'customers.area as customer_area',
                'sale_items.product_id',
                DB::raw("COALESCE(products.item_code, 'MANUAL') as product_code"),
                DB::raw("COALESCE(sale_items.product_name, products.item_name) as product_name"),
                DB::raw("COALESCE(brands.name, '-') as brand_name"),
                DB::raw("COALESCE(categories.name, '-') as category_name"),
                DB::raw("SUM(sale_items.total_pieces) as sold_qty"),
                DB::raw("SUM(sale_items.total) as gross_amount"),
                DB::raw("COUNT(DISTINCT sales.id) as invoice_count")
            )
            ->whereIn('sales.sale_status', ['posted', 'completed', 'booked', 'draft'])
            ->when($branchId !== null, fn($q) => $q->where('sales.branch_id', $branchId));

        if ($fromDate) {
            $salesQuery->whereDate('sales.created_at', '>=', $fromDate);
        }
        if ($toDate) {
            $salesQuery->whereDate('sales.created_at', '<=', $toDate);
        }
        if (!empty($customerIds)) {
            $salesQuery->whereIn('sales.customer_id', $customerIds);
        }
        if (!empty($productIds)) {
            $salesQuery->whereIn('sale_items.product_id', $productIds);
        }
        if (!empty($categoryIds)) {
            $salesQuery->whereIn('products.category_id', $categoryIds);
        }
        if (!empty($brandIds)) {
            $salesQuery->whereIn('products.brand_id', $brandIds);
        }

        $pLoc = $request->province;
        $cLoc = $request->city;
        $aLoc = $request->area;

        if ($pLoc && $pLoc !== 'all') {
            $salesQuery->where('customers.province', $pLoc);
        }
        if ($cLoc && $cLoc !== 'all') {
            $salesQuery->where('customers.city', $cLoc);
        }
        if ($aLoc && $aLoc !== 'all') {
            $salesQuery->where('customers.area', $aLoc);
        }

        $salesData = $salesQuery->groupBy(
            'sales.customer_id',
            'customers.customer_name',
            'customers.customer_id',
            'customers.mobile',
            'customers.province',
            'customers.city',
            'customers.area',
            'sale_items.product_id',
            'products.item_code',
            'sale_items.product_name',
            'products.item_name',
            'brands.name',
            'categories.name'
        )->get();

        // 2. Query Returns Data
        $returnQuery = DB::table('sale_return_items')
            ->join('sale_returns', 'sale_return_items.sale_return_id', '=', 'sale_returns.id')
            ->select(
                'sale_returns.customer_id',
                'sale_return_items.product_id',
                DB::raw("SUM(sale_return_items.qty) as return_qty"),
                DB::raw("SUM(sale_return_items.line_total) as return_amount")
            )
            ->whereIn('sale_returns.status', ['approved', 'posted', 'completed'])
            ->when($branchId !== null, fn($q) => $q->where('sale_returns.branch_id', $branchId));

        if ($fromDate) {
            $returnQuery->whereDate('sale_returns.created_at', '>=', $fromDate);
        }
        if ($toDate) {
            $returnQuery->whereDate('sale_returns.created_at', '<=', $toDate);
        }
        if (!empty($customerIds)) {
            $returnQuery->whereIn('sale_returns.customer_id', $customerIds);
        }
        if (!empty($productIds)) {
            $returnQuery->whereIn('sale_return_items.product_id', $productIds);
        }

        if (($pLoc && $pLoc !== 'all') || ($cLoc && $cLoc !== 'all') || ($aLoc && $aLoc !== 'all')) {
            $returnQuery->join('customers', 'sale_returns.customer_id', '=', 'customers.id');
            if ($pLoc && $pLoc !== 'all') $returnQuery->where('customers.province', $pLoc);
            if ($cLoc && $cLoc !== 'all') $returnQuery->where('customers.city', $cLoc);
            if ($aLoc && $aLoc !== 'all') $returnQuery->where('customers.area', $aLoc);
        }

        $returnsData = $returnQuery->groupBy('sale_returns.customer_id', 'sale_return_items.product_id')->get();

        // Build Lookup key for returns: "cust_id_prod_id"
        $returnsLookup = [];
        foreach ($returnsData as $r) {
            $key = ($r->customer_id ?? 0) . '_' . ($r->product_id ?? 0);
            $returnsLookup[$key] = [
                'return_qty' => (float) $r->return_qty,
                'return_amount' => (float) $r->return_amount,
            ];
        }

        // 3. Group by Customer
        $grouped = [];
        $totalInvoicesCount = 0;
        $totalSoldQty = 0;
        $totalReturnQty = 0;
        $totalNetQty = 0;
        $totalGrossAmount = 0;
        $totalReturnAmount = 0;
        $totalNetSaleAmount = 0;

        foreach ($salesData as $row) {
            $custId = $row->customer_id ?? 0;
            $custName = $row->customer_name ?: 'Walking Customer';

            if (!isset($grouped[$custId])) {
                $grouped[$custId] = [
                    'customer_id' => $custId,
                    'customer_name' => $custName,
                    'customer_code' => $row->customer_code,
                    'customer_mobile' => $row->customer_mobile ?: '-',
                    'customer_province' => $row->customer_province ?: '-',
                    'customer_city' => $row->customer_city ?: '-',
                    'customer_area' => $row->customer_area ?: '-',
                    'gross_amount' => 0,
                    'return_amount' => 0,
                    'net_amount' => 0,
                    'sold_qty' => 0,
                    'return_qty' => 0,
                    'net_qty' => 0,
                    'products' => [],
                ];
            }

            $prodId = $row->product_id ?? 0;
            $lookupKey = $custId . '_' . $prodId;
            $retQty = isset($returnsLookup[$lookupKey]) ? $returnsLookup[$lookupKey]['return_qty'] : 0;
            $retAmt = isset($returnsLookup[$lookupKey]) ? $returnsLookup[$lookupKey]['return_amount'] : 0;

            $soldQty = (float) $row->sold_qty;
            $grossAmt = (float) $row->gross_amount;
            $netQty = $soldQty - $retQty;
            $netAmt = $grossAmt - $retAmt;
            $avgPrice = $soldQty > 0 ? ($grossAmt / $soldQty) : 0;

            $grouped[$custId]['products'][] = [
                'product_id' => $prodId,
                'product_code' => $row->product_code,
                'product_name' => $row->product_name,
                'brand_name' => $row->brand_name,
                'category_name' => $row->category_name,
                'sold_qty' => $soldQty,
                'avg_price' => $avgPrice,
                'gross_amount' => $grossAmt,
                'return_qty' => $retQty,
                'return_amount' => $retAmt,
                'net_qty' => $netQty,
                'net_amount' => $netAmt,
            ];

            $grouped[$custId]['gross_amount'] += $grossAmt;
            $grouped[$custId]['return_amount'] += $retAmt;
            $grouped[$custId]['net_amount'] += $netAmt;
            $grouped[$custId]['sold_qty'] += $soldQty;
            $grouped[$custId]['return_qty'] += $retQty;
            $grouped[$custId]['net_qty'] += $netQty;

            $totalSoldQty += $soldQty;
            $totalReturnQty += $retQty;
            $totalNetQty += $netQty;
            $totalGrossAmount += $grossAmt;
            $totalReturnAmount += $retAmt;
            $totalNetSaleAmount += $netAmt;
            $totalInvoicesCount += (int) $row->invoice_count;
        }

        $totalCustomersCount = count($grouped);

        $summary = [
            'total_customers' => $totalCustomersCount,
            'total_invoices' => $totalInvoicesCount,
            'total_qty' => number_format($totalSoldQty, 2),
            'total_return_qty' => number_format($totalReturnQty, 2),
            'net_qty' => number_format($totalNetQty, 2),
            'gross_amount' => 'Rs ' . number_format($totalGrossAmount, 2),
            'return_amount' => 'Rs ' . number_format($totalReturnAmount, 2),
            'net_sale_amount' => 'Rs ' . number_format($totalNetSaleAmount, 2),
        ];

        return response()->json([
            'summary' => $summary,
            'customers' => array_values($grouped)
        ]);
    }

    /**
     * Sales Officer Wise Sale Report
     */
    public function sales_officer_sale_report(Request $request)
    {
        $salesOfficers = \App\Models\SalesOfficer::orderBy('name')->get();
        $customers = \App\Models\Customer::orderBy('customer_name')->get();
        return view('admin_panel.reporting.sales_officer_sale_report', compact('salesOfficers', 'customers'));
    }

    /**
     * Fetch Sales Officer Wise Sale Report (Detailed & Summary)
     */
    public function fetchSalesOfficerSaleReport(Request $request)
    {
        $start = $request->start_date;
        $end = $request->end_date;
        $salesOfficerId = $request->sales_officer_id;
        $customerId = $request->customer_id;

        $query = \App\Models\Sale::with(['customer_relation.salesOfficer', 'salesOfficer', 'items.product', 'returns.items'])
            ->whereNotIn('sale_status', ['cancelled']);

        $pSO = $request->province;
        $cSO = $request->city;
        $aSO = $request->area;
        if ($pSO && $pSO !== 'all') {
            $query->whereHas('customer_relation', fn($q) => $q->where('province', $pSO));
        }
        if ($cSO && $cSO !== 'all') {
            $query->whereHas('customer_relation', fn($q) => $q->where('city', $cSO));
        }
        if ($aSO && $aSO !== 'all') {
            $query->whereHas('customer_relation', fn($q) => $q->where('area', $aSO));
        }

        if (!empty($start)) {
            $query->whereDate('created_at', '>=', $start);
        }
        if (!empty($end)) {
            $query->whereDate('created_at', '<=', $end);
        }

        if (!empty($customerId) && $customerId !== 'all') {
            $query->where('customer_id', $customerId);
        }

        if (!empty($salesOfficerId) && $salesOfficerId !== 'all') {
            $query->where(function($q) use ($salesOfficerId) {
                $q->where('sales_officer_id', $salesOfficerId)
                  ->orWhere(function($sub) use ($salesOfficerId) {
                      $sub->where(function($nullQ) {
                          $nullQ->whereNull('sales_officer_id')
                                ->orWhere('sales_officer_id', 0)
                                ->orWhere('sales_officer_id', '');
                      })->whereHas('customer_relation', function($custQ) use ($salesOfficerId) {
                          $custQ->where('sales_officer_id', $salesOfficerId);
                      });
                  });
            });
        }

        $sales = $query->orderBy('created_at', 'desc')->get();

        // Group summary by Sales Officer
        $officerSummary = [];
        $transformed = [];

        foreach ($sales as $sale) {
            $officerObj = null;
            if (!empty($sale->sales_officer_id) && $sale->salesOfficer) {
                $officerObj = $sale->salesOfficer;
            } elseif ($sale->customer_relation && $sale->customer_relation->salesOfficer) {
                $officerObj = $sale->customer_relation->salesOfficer;
            }

            $officerId = $officerObj ? (int)$officerObj->id : 0;
            $officerName = $officerObj ? $officerObj->name : 'Direct / Unassigned';
            $commissionRate = $officerObj ? (float)($officerObj->commission_rate ?? 0) : 0.00;

            $gross = (float)($sale->total_gross > 0 ? $sale->total_gross : $sale->total_bill_amount);
            $inlineDisc = 0;
            $totalQty = 0;
            $itemsList = [];

            foreach ($sale->items as $it) {
                $inlineDisc += (float) ($it->discount_amount ?? 0);
                $itQty = (float) ($it->qty_box ?? $it->qty ?? $it->total_pieces ?? 0);
                $totalQty += $itQty;
                $pName = $it->product ? $it->product->item_name : ($it->is_manual ? $it->product_name : 'Item');
                $itemsList[] = $pName . ' (' . $itQty . ')';
            }

            $addDisc = (float) ($sale->total_extradiscount ?? 0);
            $totalDiscount = $inlineDisc + $addDisc;

            if ($gross <= 0) {
                $gross = (float) $sale->total_net + $totalDiscount;
            }

            $billNet = (float) ($sale->total_net ?? ($gross - $totalDiscount));

            // Return calculation
            $retAmount = 0;
            if ($sale->returns && $sale->returns->count() > 0) {
                $retAmount = (float) $sale->returns->sum('net_amount');
            }
            if ($retAmount <= 0) {
                $linkedReturn = \App\Models\SaleReturn::where('remarks', 'LIKE', '%Invoice #'.$sale->invoice_no.'%')->first();
                if ($linkedReturn) {
                    $retAmount = (float) ($linkedReturn->net_amount ?? $linkedReturn->items->sum('line_total'));
                }
            }

            // Net Realized Sale = Bill Net - Return Amount
            $netRealized = max(0, $billNet - $retAmount);

            // Commission amount on realized net sale
            $commAmount = ($netRealized * $commissionRate) / 100;

            if (!isset($officerSummary[$officerId])) {
                $officerSummary[$officerId] = [
                    'officer_id' => $officerId,
                    'officer_name' => $officerName,
                    'commission_rate' => $commissionRate,
                    'total_invoices' => 0,
                    'total_qty' => 0,
                    'total_gross' => 0,
                    'total_discount' => 0,
                    'total_returns' => 0,
                    'total_net' => 0,
                    'commission_amount' => 0,
                ];
            }

            $officerSummary[$officerId]['total_invoices'] += 1;
            $officerSummary[$officerId]['total_qty'] += $totalQty;
            $officerSummary[$officerId]['total_gross'] += $gross;
            $officerSummary[$officerId]['total_discount'] += $totalDiscount;
            $officerSummary[$officerId]['total_returns'] += $retAmount;
            $officerSummary[$officerId]['total_net'] += $netRealized;
            $officerSummary[$officerId]['commission_amount'] += $commAmount;

            $transformed[] = [
                'id' => $sale->id,
                'invoice_no' => $sale->invoice_no,
                'created_at_formatted' => $sale->created_at ? $sale->created_at->format('d/m/Y h:i A') : '',
                'customer_name' => $sale->customer_relation ? $sale->customer_relation->customer_name : ($sale->walkin_name ?: 'Walk-in'),
                'customer_province' => $sale->customer_relation->province ?? '',
                'customer_city' => $sale->customer_relation->city ?? '',
                'customer_area' => $sale->customer_relation->area ?? '',
                'customer_code' => $sale->customer_relation->customer_id ?? '',
                'sales_officer_id' => $officerId,
                'sales_officer_name' => $officerName,
                'po_no' => $sale->po_no ?? '',
                'po_date' => $sale->po_date ? \Carbon\Carbon::parse($sale->po_date)->format('d/m/Y') : '',
                'reference' => $sale->reference ?? '',
                'status' => $sale->sale_status,
                'products' => implode(', ', $itemsList),
                'total_qty' => $totalQty,
                'gross_amount' => $gross,
                'discount' => $totalDiscount,
                'returns' => $retAmount,
                'net_amount' => $netRealized,
            ];
        }

        return response()->json([
            'sales' => $transformed,
            'summary' => array_values($officerSummary),
            'totals' => [
                'total_sales' => count($transformed),
                'total_qty' => array_sum(array_column($officerSummary, 'total_qty')),
                'total_gross' => array_sum(array_column($officerSummary, 'total_gross')),
                'total_discount' => array_sum(array_column($officerSummary, 'total_discount')),
                'total_returns' => array_sum(array_column($officerSummary, 'total_returns')),
                'total_net' => array_sum(array_column($officerSummary, 'total_net')),
                'total_commission' => array_sum(array_column($officerSummary, 'commission_amount')),
            ]
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // BRANCH SUMMARY REPORT  (Super Admin only)
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Show the branch summary report page.
     */
    public function branch_summary_report()
    {
        $branches = \App\Models\Branch::orderBy('name')->get();
        return view('admin_panel.reports.branch_summary', compact('branches'));
    }

    /**
     * Fetch aggregated financial data per branch (or all branches).
     * Super Admin only – branch-scoped users will get a 403 from the route middleware.
     */
    public function fetchBranchSummary(Request $request)
    {
        $start     = $request->filled('start_date') ? $request->start_date . ' 00:00:00' : null;
        $end       = $request->filled('end_date')   ? $request->end_date   . ' 23:59:59' : null;
        $branchId  = $request->filled('branch_id')  ? $request->branch_id  : null;

        // Default to current month
        if (!$start && !$end) {
            $start = now()->startOfMonth()->startOfDay()->toDateTimeString();
            $end   = now()->endOfDay()->toDateTimeString();
        }

        $branchQuery = \App\Models\Branch::orderBy('name');
        if ($branchId) {
            $branchQuery->where('id', $branchId);
        }
        $branches = $branchQuery->get();

        $summary = [];

        foreach ($branches as $branch) {
            // ── Purchases ──────────────────────────────────────────────────
            $purchaseQuery = DB::table('purchases')
                ->where('branch_id', $branch->id)
                ->whereNull('deleted_at');

            if ($start && $end) {
                $purchaseQuery->whereBetween('created_at', [$start, $end]);
            }

            $totalPurchases    = (float) $purchaseQuery->sum('net_amount');
            $totalPurchaseCount = (int)   $purchaseQuery->count();

            // ── Sales ───────────────────────────────────────────────────────
            // sales table may not have branch_id yet; guard with column check
            $salesQuery = DB::table('sales');
            if (DB::getSchemaBuilder()->hasColumn('sales', 'branch_id')) {
                $salesQuery->where('branch_id', $branch->id);
            } else {
                // Fallback: join through user if branch_id not on sales
                $salesQuery->whereRaw('1=0'); // no data until column added
            }
            if ($start && $end) {
                $salesQuery->whereBetween('created_at', [$start, $end]);
            }

            $totalSales     = (float) $salesQuery->sum('total_net');
            $totalSaleCount = (int)   $salesQuery->count();

            // ── Expenses ───────────────────────────────────────────────────
            $expenseQuery = DB::table('expense_vouchers');
            if (DB::getSchemaBuilder()->hasColumn('expense_vouchers', 'branch_id')) {
                $expenseQuery->where('branch_id', $branch->id);
            } else {
                $expenseQuery->whereRaw('1=0');
            }
            if ($start && $end) {
                $expenseQuery->whereBetween('created_at', [$start, $end]);
            }
            $totalExpenses = (float) $expenseQuery->sum('total_amount');

            // ── Net Profit (simple) ────────────────────────────────────────
            $netProfit = $totalSales - $totalPurchases - $totalExpenses;

            $summary[] = [
                'branch_id'          => $branch->id,
                'branch_name'        => $branch->name,
                'branch_address'     => $branch->address,
                'total_purchases'    => $totalPurchases,
                'purchase_count'     => $totalPurchaseCount,
                'total_sales'        => $totalSales,
                'sale_count'         => $totalSaleCount,
                'total_expenses'     => $totalExpenses,
                'net_profit'         => $netProfit,
            ];
        }

        $grandTotals = [
            'total_purchases' => array_sum(array_column($summary, 'total_purchases')),
            'total_sales'     => array_sum(array_column($summary, 'total_sales')),
            'total_expenses'  => array_sum(array_column($summary, 'total_expenses')),
            'net_profit'      => array_sum(array_column($summary, 'net_profit')),
        ];

        return response()->json([
            'summary'      => $summary,
            'grand_totals' => $grandTotals,
            'period'       => ['start' => $start, 'end' => $end],
        ]);
    }

    /**
     * Trial Balance Report View
     */
    public function trial_balance_report()
    {
        return view('admin_panel.reporting.trial_balance_report');
    }

    /**
     * Fetch Trial Balance Data (Debits & Credits across all Accounts)
     */
    public function fetch_trial_balance(Request $request)
    {
        $branchId = $this->getBranchScopeId();
        $startDate = $request->start_date ?: date('Y-01-01');
        $endDate = $request->end_date ?: date('Y-m-d');
        $endDateTime = $endDate . ' 23:59:59';

        $balanceService = app(\App\Services\BalanceService::class);

        $accounts = DB::table('accounts')
            ->leftJoin('account_heads', 'accounts.head_id', '=', 'account_heads.id')
            ->when($branchId !== null, fn($q) => $q->where('accounts.branch_id', $branchId))
            ->select(
                'accounts.id',
                'accounts.account_code',
                'accounts.title',
                'accounts.type as normal_type',
                'accounts.opening_balance',
                'account_heads.name as head_name'
            )
            ->orderBy('account_heads.name')
            ->orderBy('accounts.title')
            ->get();

        $rows = [];
        $totalOpeningDr = 0;
        $totalOpeningCr = 0;
        $totalPeriodDr  = 0;
        $totalPeriodCr  = 0;
        $totalClosingDr = 0;
        $totalClosingCr = 0;

        foreach ($accounts as $acc) {
            $initialOb = (float)($acc->opening_balance ?? 0);
            $normType = strtolower($acc->normal_type ?? 'debit');

            // Prior period journal entries
            $prior = DB::table('journal_entries')
                ->where('account_id', $acc->id)
                ->where('entry_date', '<', $startDate)
                ->where('description', 'NOT LIKE', 'Opening Balance%')
                ->selectRaw('COALESCE(SUM(debit), 0) as dr, COALESCE(SUM(credit), 0) as cr')
                ->first();

            $priorDr = (float)($prior->dr ?? 0);
            $priorCr = (float)($prior->cr ?? 0);

            if ($normType === 'credit') {
                $netOpening = $initialOb + $priorCr - $priorDr;
                $openDr = $netOpening < 0 ? abs($netOpening) : 0;
                $openCr = $netOpening >= 0 ? $netOpening : 0;
            } else {
                $netOpening = $initialOb + $priorDr - $priorCr;
                $openDr = $netOpening >= 0 ? $netOpening : 0;
                $openCr = $netOpening < 0 ? abs($netOpening) : 0;
            }

            // Current period journal entries
            $period = DB::table('journal_entries')
                ->where('account_id', $acc->id)
                ->whereBetween('entry_date', [$startDate, $endDateTime])
                ->where('description', 'NOT LIKE', 'Opening Balance%')
                ->selectRaw('COALESCE(SUM(debit), 0) as dr, COALESCE(SUM(credit), 0) as cr')
                ->first();

            $periodDr = (float)($period->dr ?? 0);
            $periodCr = (float)($period->cr ?? 0);

            // Closing Balance
            $netClosing = ($openDr - $openCr) + ($periodDr - $periodCr);
            $closeDr = $netClosing > 0 ? $netClosing : 0;
            $closeCr = $netClosing < 0 ? abs($netClosing) : 0;

            if ($openDr == 0 && $openCr == 0 && $periodDr == 0 && $periodCr == 0 && $closeDr == 0 && $closeCr == 0) {
                continue;
            }

            $rows[] = [
                'code'        => $acc->account_code ?: 'A-' . str_pad($acc->id, 4, '0', STR_PAD_LEFT),
                'title'       => $acc->title,
                'head'        => $acc->head_name ?: 'General',
                'opening_dr'  => round($openDr, 2),
                'opening_cr'  => round($openCr, 2),
                'period_dr'   => round($periodDr, 2),
                'period_cr'   => round($periodCr, 2),
                'closing_dr'  => round($closeDr, 2),
                'closing_cr'  => round($closeCr, 2),
            ];

            $totalOpeningDr += $openDr;
            $totalOpeningCr += $openCr;
            $totalPeriodDr  += $periodDr;
            $totalPeriodCr  += $periodCr;
            $totalClosingDr += $closeDr;
            $totalClosingCr += $closeCr;
        }

        // Accounts Receivable Control
        $custBalPrior = DB::table('journal_entries')
            ->where('party_type', \App\Models\Customer::class)
            ->when($branchId !== null, fn($q) => $q->where('branch_id', $branchId))
            ->where('entry_date', '<', $startDate)
            ->selectRaw('COALESCE(SUM(debit) - SUM(credit), 0) as bal')
            ->value('bal') ?? 0;
        $custOb = (float)DB::table('customers')
            ->when($branchId !== null, fn($q) => $q->where('branch_id', $branchId))
            ->sum('opening_balance');
        $custOpenNet = $custOb + (float)$custBalPrior;

        $custPeriod = DB::table('journal_entries')
            ->where('party_type', \App\Models\Customer::class)
            ->when($branchId !== null, fn($q) => $q->where('branch_id', $branchId))
            ->whereBetween('entry_date', [$startDate, $endDateTime])
            ->where('description', 'NOT LIKE', 'Opening Balance%')
            ->selectRaw('COALESCE(SUM(debit), 0) as dr, COALESCE(SUM(credit), 0) as cr')
            ->first();
        $custPeriodDr = (float)($custPeriod->dr ?? 0);
        $custPeriodCr = (float)($custPeriod->cr ?? 0);
        $custCloseNet = $custOpenNet + $custPeriodDr - $custPeriodCr;

        if ($custOpenNet != 0 || $custPeriodDr != 0 || $custPeriodCr != 0 || $custCloseNet != 0) {
            $cOpenDr = $custOpenNet > 0 ? $custOpenNet : 0;
            $cOpenCr = $custOpenNet < 0 ? abs($custOpenNet) : 0;
            $cCloseDr = $custCloseNet > 0 ? $custCloseNet : 0;
            $cCloseCr = $custCloseNet < 0 ? abs($custCloseNet) : 0;

            $rows[] = [
                'code'        => 'AR-CONTROL',
                'title'       => 'Accounts Receivable (Customers Control)',
                'head'        => 'Current Assets',
                'opening_dr'  => round($cOpenDr, 2),
                'opening_cr'  => round($cOpenCr, 2),
                'period_dr'   => round($custPeriodDr, 2),
                'period_cr'   => round($custPeriodCr, 2),
                'closing_dr'  => round($cCloseDr, 2),
                'closing_cr'  => round($cCloseCr, 2),
            ];

            $totalOpeningDr += $cOpenDr;
            $totalOpeningCr += $cOpenCr;
            $totalPeriodDr  += $custPeriodDr;
            $totalPeriodCr  += $custPeriodCr;
            $totalClosingDr += $cCloseDr;
            $totalClosingCr += $cCloseCr;
        }

        // Accounts Payable Control
        $vendBalPrior = DB::table('journal_entries')
            ->where('party_type', \App\Models\Vendor::class)
            ->when($branchId !== null, fn($q) => $q->where('branch_id', $branchId))
            ->where('entry_date', '<', $startDate)
            ->selectRaw('COALESCE(SUM(credit) - SUM(debit), 0) as bal')
            ->value('bal') ?? 0;
        $vendOb = (float)DB::table('vendors')
            ->when($branchId !== null, fn($q) => $q->where('branch_id', $branchId))
            ->sum('opening_balance');
        $vendOpenNet = $vendOb + (float)$vendBalPrior;

        $vendPeriod = DB::table('journal_entries')
            ->where('party_type', \App\Models\Vendor::class)
            ->when($branchId !== null, fn($q) => $q->where('branch_id', $branchId))
            ->whereBetween('entry_date', [$startDate, $endDateTime])
            ->where('description', 'NOT LIKE', 'Opening Balance%')
            ->selectRaw('COALESCE(SUM(debit), 0) as dr, COALESCE(SUM(credit), 0) as cr')
            ->first();
        $vendPeriodDr = (float)($vendPeriod->dr ?? 0);
        $vendPeriodCr = (float)($vendPeriod->cr ?? 0);
        $vendCloseNet = $vendOpenNet + $vendPeriodCr - $vendPeriodDr;

        if ($vendOpenNet != 0 || $vendPeriodDr != 0 || $vendPeriodCr != 0 || $vendCloseNet != 0) {
            $vOpenDr = $vendOpenNet < 0 ? abs($vendOpenNet) : 0;
            $vOpenCr = $vendOpenNet >= 0 ? $vendOpenNet : 0;
            $vCloseDr = $vendCloseNet < 0 ? abs($vendCloseNet) : 0;
            $vCloseCr = $vendCloseNet >= 0 ? $vendCloseNet : 0;

            $rows[] = [
                'code'        => 'AP-CONTROL',
                'title'       => 'Accounts Payable (Vendors Control)',
                'head'        => 'Current Liabilities',
                'opening_dr'  => round($vOpenDr, 2),
                'opening_cr'  => round($vOpenCr, 2),
                'period_dr'   => round($vendPeriodDr, 2),
                'period_cr'   => round($vendPeriodCr, 2),
                'closing_dr'  => round($vCloseDr, 2),
                'closing_cr'  => round($vCloseCr, 2),
            ];

            $totalOpeningDr += $vOpenDr;
            $totalOpeningCr += $vOpenCr;
            $totalPeriodDr  += $vendPeriodDr;
            $totalPeriodCr  += $vendPeriodCr;
            $totalClosingDr += $vCloseDr;
            $totalClosingCr += $vCloseCr;
        }

        return response()->json([
            'date_range' => date('d-M-Y', strtotime($startDate)) . ' to ' . date('d-M-Y', strtotime($endDate)),
            'rows'       => $rows,
            'totals'     => [
                'opening_dr' => round($totalOpeningDr, 2),
                'opening_cr' => round($totalOpeningCr, 2),
                'period_dr'  => round($totalPeriodDr, 2),
                'period_cr'  => round($totalPeriodCr, 2),
                'closing_dr' => round($totalClosingDr, 2),
                'closing_cr' => round($totalClosingCr, 2),
            ],
            'is_balanced' => abs($totalClosingDr - $totalClosingCr) < 1.0,
        ]);
    }

    /**
     * General Ledger Report View
     */
    public function general_ledger_report(Request $request)
    {
        $accounts = DB::table('accounts')
            ->leftJoin('account_heads', 'accounts.head_id', '=', 'account_heads.id')
            ->select('accounts.id', 'accounts.title', 'accounts.account_code', 'account_heads.name as head_name')
            ->orderBy('accounts.title')
            ->get();

        return view('admin_panel.reporting.general_ledger_report', compact('accounts'));
    }

    /**
     * Fetch General Ledger Transactions for Selected Account
     */
    public function fetch_general_ledger(Request $request)
    {
        $accountId = $request->account_id;
        $startDate = $request->start_date ?: date('Y-01-01');
        $endDate = $request->end_date ?: date('Y-m-d');
        $endDateTime = $endDate . ' 23:59:59';

        if (!$accountId) {
            return response()->json(['error' => 'Please select an account'], 400);
        }

        $account = DB::table('accounts')
            ->leftJoin('account_heads', 'accounts.head_id', '=', 'account_heads.id')
            ->where('accounts.id', $accountId)
            ->select('accounts.*', 'account_heads.name as head_name')
            ->first();

        if (!$account) {
            return response()->json(['error' => 'Account not found'], 404);
        }

        $normType = strtolower($account->type ?? 'debit');
        $initialOb = (float)($account->opening_balance ?? 0);

        // Prior transactions
        $prior = DB::table('journal_entries')
            ->where('account_id', $accountId)
            ->where('entry_date', '<', $startDate)
            ->where('description', 'NOT LIKE', 'Opening Balance%')
            ->selectRaw('COALESCE(SUM(debit), 0) as dr, COALESCE(SUM(credit), 0) as cr')
            ->first();

        $priorDr = (float)($prior->dr ?? 0);
        $priorCr = (float)($prior->cr ?? 0);

        $openingBalance = ($normType === 'credit')
            ? ($initialOb + $priorCr - $priorDr)
            : ($initialOb + $priorDr - $priorCr);

        // Period entries
        $entries = DB::table('journal_entries')
            ->where('account_id', $accountId)
            ->whereBetween('entry_date', [$startDate, $endDateTime])
            ->where('description', 'NOT LIKE', 'Opening Balance%')
            ->orderBy('entry_date', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        $transactions = [];
        $runningBalance = $openingBalance;
        $totalDr = 0;
        $totalCr = 0;

        foreach ($entries as $e) {
            $dr = (float)($e->debit ?? 0);
            $cr = (float)($e->credit ?? 0);

            if ($normType === 'credit') {
                $runningBalance += ($cr - $dr);
            } else {
                $runningBalance += ($dr - $cr);
            }

            $totalDr += $dr;
            $totalCr += $cr;

            $transactions[] = [
                'date'        => date('d-M-Y', strtotime($e->entry_date)),
                'description' => $e->description,
                'source_type' => class_basename($e->source_type ?? ''),
                'source_id'   => $e->source_id,
                'debit'       => $dr,
                'credit'      => $cr,
                'balance'     => $runningBalance,
            ];
        }

        return response()->json([
            'account' => [
                'id'    => $account->id,
                'title' => $account->title,
                'code'  => $account->account_code ?: 'A-' . str_pad($account->id, 4, '0', STR_PAD_LEFT),
                'head'  => $account->head_name ?: 'General',
                'type'  => ucfirst($normType),
            ],
            'date_range'      => date('d-M-Y', strtotime($startDate)) . ' to ' . date('d-M-Y', strtotime($endDate)),
            'opening_balance' => $openingBalance,
            'closing_balance' => $runningBalance,
            'total_debit'     => $totalDr,
            'total_credit'    => $totalCr,
            'transactions'    => $transactions,
        ]);
    }

    /**
     * Tax Report: Purchase Taxes Paid vs Sale Taxes Charged
     */
    public function tax_report()
    {
        $vendors = \App\Models\Vendor::orderBy('name')->get(['id', 'name']);
        $customers = \App\Models\Customer::orderBy('customer_name')->get(['id', 'customer_name', 'customer_id']);
        $branches = (auth()->user() && method_exists(auth()->user(), 'isSuperAdmin') && auth()->user()->isSuperAdmin())
            ? \App\Models\Branch::orderBy('name')->get(['id', 'name'])
            : collect();

        return view('admin_panel.reporting.tax_report', compact('vendors', 'customers', 'branches'));
    }

    /**
     * AJAX Data for Purchase vs Sale Tax Report (Taxation-wise, Item-wise, Client-wise, Invoice-wise)
     */
    public function fetchTaxReport(Request $request)
    {
        $startDate = $request->input('start_date', now()->startOfMonth()->format('Y-m-d'));
        $endDate = $request->input('end_date', now()->format('Y-m-d'));
        $statusMode = $request->input('status_mode', 'posted'); // posted | all
        $vendorId = $request->input('vendor_id');
        $customerId = $request->input('customer_id');
        $branchId = $request->input('branch_id');

        $isSuperAdmin = auth()->user() && method_exists(auth()->user(), 'isSuperAdmin') && auth()->user()->isSuperAdmin();

        $classifyTaxCategory = function ($taxType, $isThirdSchedule = false, $rate = 0.0, $mrpTax = 0.0, $stTax = 0.0) {
            if ($taxType) {
                $title = strtoupper(trim((string) $taxType->title));
                if (str_contains($title, 'EXEMPT')) {
                    return 'EXEMPT ITEMS (0%)';
                }
                if (str_contains($title, 'REDUCED')) {
                    return 'REDUCED RATE ITEMS (' . rtrim(rtrim(number_format((float) ($taxType->st_purchase_rate ?: $taxType->st_sale_rate ?: $rate), 2), '0'), '.') . '%)';
                }
                if (str_contains($title, 'NON THIRD') || str_contains($title, 'NON-THIRD')) {
                    return 'NON-THIRD SCHEDULE ITEMS';
                }
                if (str_contains($title, 'THIRD') || $taxType->isThirdSchedule()) {
                    return 'THIRD SCHEDULE ITEMS (MRP)';
                }

                return $taxType->title;
            }

            if ($isThirdSchedule || $mrpTax > 0) {
                return 'THIRD SCHEDULE ITEMS (MRP)';
            }
            if ($rate > 0 && $rate < 18) {
                return 'REDUCED RATE ITEMS (' . rtrim(rtrim(number_format($rate, 2), '0'), '.') . '%)';
            }
            if ($stTax > 0 || $rate >= 18) {
                return 'NON-THIRD SCHEDULE ITEMS';
            }

            return 'EXEMPT ITEMS (0%)';
        };

        // 1. Purchase Query (with items + product + taxType)
        $purchaseQuery = \App\Models\Purchase::with(['vendor:id,name', 'items.product:id,item_name,item_code,tax_type_id,is_third_schedule', 'items.product.taxType', 'items.taxType'])
            ->whereDate('purchase_date', '>=', $startDate)
            ->whereDate('purchase_date', '<=', $endDate);

        if ($statusMode !== 'all') {
            $purchaseQuery->whereIn('status_purchase', ['approved', 'posted', 'Returned', 'Partial']);
        }
        if ($vendorId) {
            $purchaseQuery->where('vendor_id', (int) $vendorId);
        }
        if ($isSuperAdmin && $branchId) {
            $purchaseQuery->where('branch_id', (int) $branchId);
        }

        $purchases = $purchaseQuery->orderByDesc('purchase_date')->orderByDesc('id')->get();

        $purchaseRows = [];
        $pTotals = [
            'count' => 0,
            'exclusive_gst' => 0.0,
            'taxable_value' => 0.0,
            'st_retail' => 0.0,
            'st_trade' => 0.0,
            'total_gst' => 0.0,
            'wht_amount' => 0.0,
            'total_tax' => 0.0,
            'net_amount' => 0.0,
        ];

        $taxationMap = [];
        $itemMap = [];

        $initTaxBucket = function ($catName) use (&$taxationMap) {
            if (! isset($taxationMap[$catName])) {
                $taxationMap[$catName] = [
                    'category' => $catName,
                    'pur_taxable_value' => 0.0,
                    'pur_gst' => 0.0,
                    'sale_taxable_value' => 0.0,
                    'sale_gst' => 0.0,
                    'diff' => 0.0,
                ];
            }
        };

        $initItemRow = function ($prodId, $itemName, $itemCode, $taxCat) use (&$itemMap) {
            if (! isset($itemMap[$prodId])) {
                $itemMap[$prodId] = [
                    'product_id' => $prodId,
                    'item_code' => $itemCode,
                    'item_name' => $itemName,
                    'tax_category' => $taxCat,
                    'pur_qty' => 0.0,
                    'pur_taxable' => 0.0,
                    'pur_discount' => 0.0,
                    'pur_tax' => 0.0,
                    'sale_qty' => 0.0,
                    'sale_taxable' => 0.0,
                    'sale_discount' => 0.0,
                    'sale_st_mrp' => 0.0,
                    'sale_further' => 0.0,
                    'sale_adv' => 0.0,
                    'sale_tax' => 0.0,
                    'tax_diff' => 0.0,
                ];
            }
        };

        foreach ($purchases as $p) {
            $stRetail = (float) ($p->total_sales_tax_on_retail ?? 0);
            $stTrade = (float) ($p->total_sales_tax_on_trade ?? 0);
            $gst = (float) ($p->total_gst ?? 0);
            if ($gst == 0.0 && ($stRetail > 0 || $stTrade > 0)) {
                $gst = $stRetail + $stTrade;
            }
            $wht = (float) ($p->wht_amount ?? 0);
            $rowTotalTax = round($gst + $wht, 2);
            $exclGst = (float) ($p->total_exclusive_gst ?? 0);
            $netAmt = (float) ($p->net_amount ?? 0);

            $invTaxableBase = 0.0;
            foreach ($p->items as $pi) {
                $tt = $pi->taxType ?? ($pi->product->taxType ?? null);
                $is3rd = (bool) ($pi->is_third_schedule || ($pi->product->is_third_schedule ?? false) || (float) ($pi->sales_tax_on_retail ?? 0) > 0);
                $rate = (float) ($pi->gst_percent ?? 0);
                $itemGst = (float) ($pi->gst_amount ?? 0);
                if ($itemGst == 0.0) {
                    $itemGst = (float) ($pi->sales_tax_on_retail ?? 0) + (float) ($pi->sales_tax_on_trade ?? 0);
                }
                // For Third Schedule, tax is applied on Retail Value; otherwise on Value After Discount / Excl GST
                $baseVal = $is3rd
                    ? (float) ($pi->retail_value ?: $pi->value_after_discount ?: $pi->exclusive_gst_amount ?: 0)
                    : (float) ($pi->value_after_discount ?: $pi->exclusive_gst_amount ?: $pi->trade_value ?: 0);

                $invTaxableBase += $baseVal;
                $taxCat = $classifyTaxCategory($tt, $is3rd, $rate, (float) ($pi->sales_tax_on_retail ?? 0), $itemGst);

                $initTaxBucket($taxCat);
                $taxationMap[$taxCat]['pur_taxable_value'] += $baseVal;
                $taxationMap[$taxCat]['pur_gst'] += $itemGst;

                if ($pi->product_id) {
                    $pName = $pi->product->item_name ?? ('Item #' . $pi->product_id);
                    $pCode = $pi->product->item_code ?? '-';
                    $initItemRow($pi->product_id, $pName, $pCode, $taxCat);
                    $itemMap[$pi->product_id]['pur_qty'] += (float) ($pi->qty ?? 0);
                    $itemMap[$pi->product_id]['pur_taxable'] += $baseVal;
                    $itemMap[$pi->product_id]['pur_discount'] += (float) ($pi->item_discount ?? 0) + (float) ($pi->company_disc_amount ?? 0) + (float) ($pi->our_disc_amount ?? 0);
                    $itemMap[$pi->product_id]['pur_tax'] += $itemGst;
                }
            }
            if ($invTaxableBase <= 0) {
                $invTaxableBase = $exclGst;
            }

            $pTotals['count']++;
            $pTotals['exclusive_gst'] += $exclGst;
            $pTotals['taxable_value'] += $invTaxableBase;
            $pTotals['st_retail'] += $stRetail;
            $pTotals['st_trade'] += $stTrade;
            $pTotals['total_gst'] += $gst;
            $pTotals['wht_amount'] += $wht;
            $pTotals['total_tax'] += $rowTotalTax;
            $pTotals['net_amount'] += $netAmt;

            $purchaseRows[] = [
                'id' => $p->id,
                'invoice_no' => $p->invoice_no ?? ('PUR-' . $p->id),
                'date' => $p->purchase_date ? \Carbon\Carbon::parse($p->purchase_date)->format('d-M-Y') : '-',
                'vendor_name' => $p->vendor->name ?? 'N/A',
                'status' => ucfirst((string) ($p->status_purchase ?? 'draft')),
                'taxable_value' => round($invTaxableBase, 2),
                'exclusive_gst' => round($exclGst, 2),
                'st_retail' => round($stRetail, 2),
                'st_trade' => round($stTrade, 2),
                'total_gst' => round($gst, 2),
                'wht_amount' => round($wht, 2),
                'total_tax' => $rowTotalTax,
                'net_amount' => round($netAmt, 2),
                'invoice_url' => route('purchase.invoice', $p->id),
            ];
        }

        // 2. Sale Query (with items + product + taxType + customer)
        $saleQuery = \App\Models\Sale::with(['customer_relation:id,customer_name,filer_type', 'items.product:id,item_name,item_code,tax_type_id,is_third_schedule,retail_price', 'items.product.taxType'])
            ->whereDate('created_at', '>=', $startDate)
            ->whereDate('created_at', '<=', $endDate);

        if ($statusMode !== 'all') {
            $saleQuery->whereIn('sale_status', ['posted', 'returned']);
        }
        if ($customerId) {
            $saleQuery->where('customer_id', (int) $customerId);
        }
        if ($isSuperAdmin && $branchId) {
            $saleQuery->where('branch_id', (int) $branchId);
        }

        $sales = $saleQuery->orderByDesc('created_at')->orderByDesc('id')->get();

        $saleRows = [];
        $clientMap = [];
        $sTotals = [
            'count' => 0,
            'gross_amount' => 0.0,
            'taxable_value' => 0.0,
            'sales_tax' => 0.0,
            'mrp_tax' => 0.0,
            'further_tax' => 0.0,
            'adv_tax' => 0.0,
            'total_gst' => 0.0,
            'total_tax' => 0.0,
            'net_amount' => 0.0,
        ];

        foreach ($sales as $s) {
            $st = (float) ($s->total_sales_tax ?? 0);
            $mrpTax = (float) ($s->total_mrp_tax ?? 0);
            $furtherTax = (float) ($s->total_further_tax ?? 0);
            $advTax = (float) ($s->total_adv_tax ?? 0);
            $rowGst = round($st + $mrpTax + $furtherTax, 2);
            $rowTotalTax = round($rowGst + $advTax, 2);
            $gross = (float) ($s->total_gross ?? $s->total_exclusive_gst ?? 0);
            $net = (float) ($s->total_net ?? 0);

            $saleInvTaxable = 0.0;
            foreach ($s->items as $si) {
                $prod = $si->product;
                $tt = $prod ? $prod->taxType : null;
                $is3rd = (bool) (($prod->is_third_schedule ?? false) || (float) ($si->mrp_amount ?? 0) > 0);
                $rate = (float) ($si->sales_tax_percent ?? 0);
                $siSt = (float) ($si->sales_tax_amount ?? 0);
                $siMrp = (float) ($si->mrp_amount ?? 0);
                $siFurther = (float) ($si->further_tax_amount ?? 0);
                $siAdv = (float) ($si->adv_tax_amount ?? 0);
                $siGst = $siSt + $siMrp + $siFurther;

                $qtyVal = (float) ($si->total_pieces ?: $si->qty ?: 0);
                $discVal = (float) ($si->discount_amount ?? 0) + (float) ($si->trade_activity ?? 0);
                $itemGross = (float) ($si->gross_amount ?: ($qtyVal * (float) ($si->price ?? 0)));
                // Base value on which Sale Tax was calculated
                if ((float) ($si->exclusive_gst_amount ?? 0) > 0) {
                    $baseVal = (float) $si->exclusive_gst_amount;
                } elseif ($is3rd && $prod && (float) ($prod->retail_price ?? 0) > 0 && $qtyVal > 0) {
                    $baseVal = $qtyVal * (float) $prod->retail_price;
                } else {
                    $baseVal = max(0, $itemGross - $discVal);
                }

                $saleInvTaxable += $baseVal;
                $taxCat = $classifyTaxCategory($tt, $is3rd, $rate, $siMrp, $siSt);

                $initTaxBucket($taxCat);
                $taxationMap[$taxCat]['sale_taxable_value'] += $baseVal;
                $taxationMap[$taxCat]['sale_gst'] += $siGst;

                if ($si->product_id) {
                    $pName = $prod->item_name ?? ('Item #' . $si->product_id);
                    $pCode = $prod->item_code ?? '-';
                    $initItemRow($si->product_id, $pName, $pCode, $taxCat);
                    $itemMap[$si->product_id]['sale_qty'] += $qtyVal;
                    $itemMap[$si->product_id]['sale_taxable'] += $baseVal;
                    $itemMap[$si->product_id]['sale_discount'] += $discVal;
                    $itemMap[$si->product_id]['sale_st_mrp'] += ($siSt + $siMrp);
                    $itemMap[$si->product_id]['sale_further'] += $siFurther;
                    $itemMap[$si->product_id]['sale_adv'] += $siAdv;
                    $itemMap[$si->product_id]['sale_tax'] += ($siGst + $siAdv);
                }
            }
            if ($saleInvTaxable <= 0) {
                $saleInvTaxable = (float) ($s->total_exclusive_gst ?: max(0, $gross - (float) ($s->total_extradiscount ?? 0)));
            }

            $sTotals['count']++;
            $sTotals['gross_amount'] += $gross;
            $sTotals['taxable_value'] += $saleInvTaxable;
            $sTotals['sales_tax'] += $st;
            $sTotals['mrp_tax'] += $mrpTax;
            $sTotals['further_tax'] += $furtherTax;
            $sTotals['adv_tax'] += $advTax;
            $sTotals['total_gst'] += $rowGst;
            $sTotals['total_tax'] += $rowTotalTax;
            $sTotals['net_amount'] += $net;

            $custName = $s->customer_relation->customer_name ?? ($s->walkin_name ?: 'Walk-in');
            $filerType = $s->customer_relation->filer_type ?? '-';
            $custKey = $s->customer_id ? ('C-' . $s->customer_id) : ('W-' . strtolower($custName));
            if (! isset($clientMap[$custKey])) {
                $clientMap[$custKey] = [
                    'customer_name' => $custName,
                    'filer_type' => $filerType,
                    'invoices' => 0,
                    'taxable_value' => 0.0,
                    'sales_tax' => 0.0,
                    'mrp_tax' => 0.0,
                    'further_tax' => 0.0,
                    'adv_tax' => 0.0,
                    'total_tax' => 0.0,
                    'net_amount' => 0.0,
                ];
            }
            $clientMap[$custKey]['invoices']++;
            $clientMap[$custKey]['taxable_value'] += $saleInvTaxable;
            $clientMap[$custKey]['sales_tax'] += $st;
            $clientMap[$custKey]['mrp_tax'] += $mrpTax;
            $clientMap[$custKey]['further_tax'] += $furtherTax;
            $clientMap[$custKey]['adv_tax'] += $advTax;
            $clientMap[$custKey]['total_tax'] += $rowTotalTax;
            $clientMap[$custKey]['net_amount'] += $net;

            $saleRows[] = [
                'id' => $s->id,
                'invoice_no' => $s->invoice_no ?? ('INV-' . $s->id),
                'date' => $s->created_at ? $s->created_at->format('d-M-Y') : '-',
                'customer_name' => $custName,
                'filer_type' => $filerType,
                'status' => ucfirst((string) ($s->sale_status ?? 'booked')),
                'taxable_value' => round($saleInvTaxable, 2),
                'gross_amount' => round($gross, 2),
                'sales_tax' => round($st, 2),
                'mrp_tax' => round($mrpTax, 2),
                'further_tax' => round($furtherTax, 2),
                'adv_tax' => round($advTax, 2),
                'total_gst' => $rowGst,
                'total_tax' => $rowTotalTax,
                'net_amount' => round($net, 2),
                'invoice_url' => route('sales.invoice', $s->id),
            ];
        }

        // Finalize Taxation Summary
        $taxationSummary = [];
        foreach ($taxationMap as $row) {
            $row['pur_taxable_value'] = round($row['pur_taxable_value'], 2);
            $row['pur_gst'] = round($row['pur_gst'], 2);
            $row['sale_taxable_value'] = round($row['sale_taxable_value'], 2);
            $row['sale_gst'] = round($row['sale_gst'], 2);
            $row['diff'] = round($row['sale_gst'] - $row['pur_gst'], 2);
            $taxationSummary[] = $row;
        }

        // Finalize Item-wise comparison (with per-unit & matched-sold-qty purchase tax)
        $itemWise = [];
        // Preload latest purchase tax/unit for items sold in period that had 0 purchases in the selected range
        $soldOnlyProductIds = collect($itemMap)
            ->filter(fn ($r) => $r['sale_qty'] > 0 && $r['pur_qty'] <= 0)
            ->keys()
            ->all();

        $fallbackPurPerUnit = [];
        if (! empty($soldOnlyProductIds)) {
            $latestPurItems = \App\Models\PurchaseItem::whereIn('product_id', $soldOnlyProductIds)
                ->whereHas('purchase', function ($q) use ($statusMode, $isSuperAdmin, $branchId) {
                    if ($statusMode !== 'all') {
                        $q->whereIn('status_purchase', ['approved', 'posted', 'Returned', 'Partial']);
                    }
                    if ($isSuperAdmin && $branchId) {
                        $q->where('branch_id', (int) $branchId);
                    }
                })
                ->orderByDesc('id')
                ->get(['product_id', 'qty', 'gst_amount', 'sales_tax_on_retail', 'sales_tax_on_trade', 'retail_value', 'value_after_discount', 'exclusive_gst_amount', 'trade_value', 'is_third_schedule']);

            foreach ($latestPurItems as $lpi) {
                if (isset($fallbackPurPerUnit[$lpi->product_id])) {
                    continue;
                }
                $lQty = (float) ($lpi->qty ?? 0);
                if ($lQty <= 0) {
                    continue;
                }
                $lGst = (float) ($lpi->gst_amount ?? 0);
                if ($lGst == 0.0) {
                    $lGst = (float) ($lpi->sales_tax_on_retail ?? 0) + (float) ($lpi->sales_tax_on_trade ?? 0);
                }
                $lBase = $lpi->is_third_schedule
                    ? (float) ($lpi->retail_value ?: $lpi->value_after_discount ?: $lpi->exclusive_gst_amount ?: 0)
                    : (float) ($lpi->value_after_discount ?: $lpi->exclusive_gst_amount ?: $lpi->trade_value ?: 0);

                $fallbackPurPerUnit[$lpi->product_id] = [
                    'tax_per_unit' => $lGst / $lQty,
                    'base_per_unit' => $lBase / $lQty,
                ];
            }
        }

        foreach ($itemMap as $row) {
            $purTaxPerUnit = $row['pur_qty'] > 0
                ? ($row['pur_tax'] / $row['pur_qty'])
                : ($fallbackPurPerUnit[$row['product_id']]['tax_per_unit'] ?? 0.0);
            $purBasePerUnit = $row['pur_qty'] > 0
                ? ($row['pur_taxable'] / $row['pur_qty'])
                : ($fallbackPurPerUnit[$row['product_id']]['base_per_unit'] ?? 0.0);

            $saleTaxPerUnit = $row['sale_qty'] > 0 ? ($row['sale_tax'] / $row['sale_qty']) : 0.0;
            $matchedPurTax = $row['sale_qty'] * $purTaxPerUnit;
            $matchedPurBase = $row['sale_qty'] * $purBasePerUnit;

            $row['pur_taxable'] = round($row['pur_taxable'], 2);
            $row['pur_discount'] = round($row['pur_discount'], 2);
            $row['pur_tax'] = round($row['pur_tax'], 2);
            $row['pur_tax_per_unit'] = round($purTaxPerUnit, 2);
            $row['matched_pur_base'] = round($matchedPurBase, 2);
            $row['matched_pur_tax'] = round($matchedPurTax, 2);
            $row['sale_taxable'] = round($row['sale_taxable'], 2);
            $row['sale_discount'] = round($row['sale_discount'], 2);
            $row['sale_st_mrp'] = round($row['sale_st_mrp'], 2);
            $row['sale_further'] = round($row['sale_further'], 2);
            $row['sale_adv'] = round($row['sale_adv'], 2);
            $row['sale_tax'] = round($row['sale_tax'], 2);
            $row['sale_tax_per_unit'] = round($saleTaxPerUnit, 2);
            $row['unit_tax_diff'] = round($saleTaxPerUnit - $purTaxPerUnit, 2);
            $row['tax_diff'] = round($row['sale_tax'] - $matchedPurTax, 2);
            $itemWise[] = $row;
        }
        usort($itemWise, fn ($a, $b) => abs($b['tax_diff']) <=> abs($a['tax_diff']));

        // Finalize Client-wise sale tax
        $clientWise = array_values(array_map(function ($c) {
            foreach (['taxable_value', 'sales_tax', 'mrp_tax', 'further_tax', 'adv_tax', 'total_tax', 'net_amount'] as $f) {
                $c[$f] = round($c[$f], 2);
            }

            return $c;
        }, $clientMap));
        usort($clientWise, fn ($a, $b) => $b['total_tax'] <=> $a['total_tax']);

        // Round totals
        foreach ($pTotals as $k => $v) {
            if ($k !== 'count') {
                $pTotals[$k] = round($v, 2);
            }
        }
        foreach ($sTotals as $k => $v) {
            if ($k !== 'count') {
                $sTotals[$k] = round($v, 2);
            }
        }

        $comparison = [
            'net_gst_diff' => round($sTotals['total_gst'] - $pTotals['total_gst'], 2),
            'net_adv_wht_diff' => round($sTotals['adv_tax'] - $pTotals['wht_amount'], 2),
            'net_total_tax_diff' => round($sTotals['total_tax'] - $pTotals['total_tax'], 2),
        ];

        return response()->json([
            'ok' => true,
            'date_range' => \Carbon\Carbon::parse($startDate)->format('d-M-Y') . ' to ' . \Carbon\Carbon::parse($endDate)->format('d-M-Y'),
            'purchase_totals' => $pTotals,
            'sale_totals' => $sTotals,
            'comparison' => $comparison,
            'taxation_summary' => $taxationSummary,
            'item_wise' => $itemWise,
            'client_wise' => $clientWise,
            'purchases' => $purchaseRows,
            'sales' => $saleRows,
        ]);
    }

}
