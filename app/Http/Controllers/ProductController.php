<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\Stock;
use App\Models\StockMovement;
use App\Models\Subcategory;
use App\Models\Unit;
use App\Models\WarehouseStock;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Milon\Barcode\DNS1D;

class ProductController extends Controller
{
    public function getPrice(Request $request)
    {
        $rawId = $request->product_id;
        $variantData = null;
        if (strpos($rawId, '|variant|') !== false) {
            $parts = explode('|variant|', $rawId);
            $realId = $parts[0];
            $variantData = json_decode(base64_decode($parts[1]), true);
            $product = Product::find($realId);
        } else {
            $product = Product::find($rawId);
        }

        if (! $product) {
            return response()->json(['retail_price' => 0]);
        }

        $price = 0;
        if ($variantData && isset($variantData['sale_price']) && (float)$variantData['sale_price'] > 0) {
            $price = (float)$variantData['sale_price'];
        } elseif ($product->size_mode === 'by_size') {
            $price = $product->price_per_m2;
        } else {
            // For by_cartons or by_pieces, use the box/piece price
            $price = $product->sale_price_per_box;
        }

        $tradePrice = $variantData && isset($variantData['purch_price']) && (float)$variantData['purch_price'] > 0
            ? (float)$variantData['purch_price']
            : (float)($product->trade_price ?? $product->purchase_price_per_piece ?? 0);

        $wholesalePrice = $variantData && isset($variantData['wholesale_price']) && (float)$variantData['wholesale_price'] > 0
            ? (float)$variantData['wholesale_price']
            : (float)($product->wholesale_price ?? 0);

        $saleDisc = $variantData && isset($variantData['sale_discount_percent']) ? (float)$variantData['sale_discount_percent'] : ($product->sale_discount_percent ?? 0);
        $purchDisc = $variantData && isset($variantData['purchase_discount_percent']) ? (float)$variantData['purchase_discount_percent'] : ($product->purchase_discount_percent ?? 0);

        return response()->json([
            'retail_price'          => $price,
            'wholesale_price'       => $wholesalePrice,
            'weight_per_piece'      => (float)($product->weight_per_piece ?? 0),
            'size_mode'             => $product->size_mode,
            'pieces_per_box'        => $product->pieces_per_box,
            'price_per_m2'          => $product->price_per_m2,
            'sale_price_per_box'    => $product->sale_price_per_box,
            'sale_price_per_piece'  => $product->sale_price_per_piece,
            'trade_price'           => $tradePrice,
            'height'                => $product->height,
            'width'                 => $product->width,
            'item_code'             => $product->item_code,
            'purchase_discount_percent' => $purchDisc,
            'sale_discount_percent'     => $saleDisc,
        ]);
    }

    public function productget()
    {
        $products = Product::all();

        return response()->json($products);
    }

    private function upsertStocks(int $productId, float $qtyDelta, int $branchId = 1, int $warehouseId = 1): void
    {
        // Fallback to first warehouse if the requested one doesn't exist
        if ($warehouseId === 1 && !\App\Models\Warehouse::find(1)) {
            $firstWh = \App\Models\Warehouse::first();
            $warehouseId = $firstWh ? $firstWh->id : (\App\Models\Warehouse::create(['warehouse_name' => 'Main Warehouse', 'location' => 'Main'])->id);
        }

        $stock = \App\Models\WarehouseStock::where('warehouse_id', $warehouseId)
            ->where('product_id', $productId)
            ->lockForUpdate()
            ->first();

        if ($stock) {
            $stock->quantity += $qtyDelta;
            $stock->save();
        } else {
            \App\Models\WarehouseStock::create([
                'warehouse_id' => $warehouseId,
                'product_id' => $productId,
                'quantity' => $qtyDelta,
                'price' => 0,
            ]);
        }
    }

    /**
     * Parse a piece size string (e.g. "400gm", "1.5kg", "500mg", or bare numeric "400" as grams) into grams.
     */
    private function parseSizeWeightInGrams(?string $sizeStr): float
    {
        $raw = strtolower(trim((string) $sizeStr));
        if ($raw === '' || $raw === '-') {
            return 0.0;
        }
        if (preg_match('/^(\d+(?:\.\d+)?)\s*(kg|kgs|kilogram|kilograms|gm|gms|grm|grms|g|gram|grams|mg|milligram|milligrams|ton|tons|tonne|tonnes|t)$/i', $raw, $m)) {
            $num = (float) $m[1];
            $unit = strtolower($m[2]);
            if ($num <= 0) {
                return 0.0;
            }
            if (in_array($unit, ['kg', 'kgs', 'kilogram', 'kilograms'], true)) {
                return round($num * 1000, 4);
            }
            if (in_array($unit, ['ton', 'tons', 'tonne', 'tonnes', 't'], true)) {
                return round($num * 1000000, 4);
            }
            if (in_array($unit, ['mg', 'milligram', 'milligrams'], true)) {
                return round($num / 1000, 4);
            }
            return round($num, 4);
        }

        // Bare number entered in Size (e.g. "400" -> 400gm)
        if (preg_match('/^(\d+(?:\.\d+)?)$/', $raw, $m)) {
            $num = (float) $m[1];
            return $num > 0 ? round($num, 4) : 0.0;
        }

        return 0.0;
    }

    /**
     * Extract an explicit unit weight (e.g. "400GM" inside "400GMX20 POUCH") from a product/variant name.
     */
    private function extractWeightFromNameGrams(?string $name): float
    {
        $str = trim((string) $name);
        if ($str === '') {
            return 0.0;
        }
        if (preg_match('/(\d+(?:\.\d+)?)\s*(kilograms|kilogram|kgs|kg|grams|gram|grms|grm|gms|gm|milligrams|milligram|mg)(?=x\d|[^a-z]|$)/i', $str, $m)) {
            return $this->parseSizeWeightInGrams($m[1] . $m[2]);
        }
        return 0.0;
    }

    /**
     * Clear cached default pages for product Select2 search.
     */
    private function forgetProductSearchCache(): void
    {
        for ($p = 1; $p <= 10; $p++) {
            Cache::forget('products_ajax_default_page_' . $p);
        }
    }

    // ===== High Performance Select2 Search (Ajax) =====
    public function ajaxSearch(Request $request)
    {
        $term = $request->get('term') ?? $request->get('q') ?? '';

        $page = (int) ($request->get('page') ?? 1);

        $query = Product::query()
            ->select('id', 'item_name', 'tracking_type', 'item_code', 'barcode_path', 'size_mode', 'unit_id', 'height', 'width', 'pieces_per_box', 'purchase_price_per_box', 'purchase_price_per_m2', 'purchase_price_per_piece', 'pieces_per_m2', 'purchase_discount_percent', 'sale_discount_percent', 'color', 'sale_price_per_piece', 'sale_price_per_box', 'retail_price', 'trade_price', 'is_third_schedule', 'hs_code', 'tax_type_id', 'model', 'weight_per_piece')
            ->with(['unit', 'taxType']);

        $user = auth()->user();
        $warehouseId = $request->get('warehouse_id');
        if ($user && !$user->isSuperAdmin() && $warehouseId) {
            if (!\App\Models\Warehouse::where('id', $warehouseId)->exists()) {
                $warehouseId = -1;
            }
        }
        if ($warehouseId) {
            $query->withSum(['warehouseStocks' => function($q) use ($warehouseId) {
                $q->where('warehouse_id', $warehouseId);
            }], 'total_pieces');
        } else {
            $query->withSum('warehouseStocks', 'total_pieces'); /* Sum PIECES, not boxes */
        }

        $query->where('is_active', true); /* Only active products */

        $isPurchaseContext = $request->boolean('is_purchase')
            || $request->get('context') === 'purchase'
            || stripos(request()->header('referer', ''), 'purchase') !== false;

        $allowZero = $request->boolean('allow_zero_stock')
            || $request->boolean('all_products')
            || $request->boolean('is_purchase')
            || $request->boolean('is_return')
            || $isPurchaseContext;
        if (!$allowZero) {
            $query->whereHas('warehouseStocks', function($q) use ($warehouseId) {
                if ($warehouseId) {
                    $q->where('warehouse_id', $warehouseId);
                }
                $q->where('total_pieces', '>', 0);
            });
        }

        if ($term !== '') {
            $termTrimmed = trim($term);
            $termEscapedSlash = str_replace('/', '\\/', $termTrimmed);
            $words = array_values(array_filter(preg_split('/\s+/', $termTrimmed)));

            $query->where(function ($q) use ($termTrimmed, $termEscapedSlash, $words) {
                $q->where('item_name', 'like', "%{$termTrimmed}%")
                    ->orWhere('item_code', 'like', "%{$termTrimmed}%")
                    ->orWhere('hs_code', 'like', "%{$termTrimmed}%")
                    ->orWhere('barcode_path', 'like', "%{$termTrimmed}%")
                    ->orWhere('color', 'like', "%{$termTrimmed}%")
                    ->orWhere('color', 'like', "%{$termEscapedSlash}%")
                    ->orWhere('model', 'like', "%{$termTrimmed}%");

                if (count($words) > 1) {
                    $q->orWhere(function ($subQ) use ($words) {
                        foreach ($words as $w) {
                            $wSlash = str_replace('/', '\\/', $w);
                            $subQ->where(function ($wordQ) use ($w, $wSlash) {
                                $wordQ->where('item_name', 'like', "%{$w}%")
                                    ->orWhere('item_code', 'like', "%{$w}%")
                                    ->orWhere('hs_code', 'like', "%{$w}%")
                                    ->orWhere('barcode_path', 'like', "%{$w}%")
                                    ->orWhere('color', 'like', "%{$w}%")
                                    ->orWhere('color', 'like', "%{$wSlash}%")
                                    ->orWhere('model', 'like', "%{$w}%");
                            });
                        }
                    });
                }
            });
        }

        $products = $query->paginate(30); // 30 per page for fast response

        $pIds = $products->pluck('id')->toArray();
        $custDiscounts = [];
        if (!empty($pIds)) {
            $custDiscounts = \Illuminate\Support\Facades\DB::table('purchase_items')
                ->whereIn('product_id', $pIds)
                ->where('customer_disc_percent', '>', 0)
                ->groupBy('product_id')
                ->select('product_id', \Illuminate\Support\Facades\DB::raw('MAX(customer_disc_percent) as cust_disc'))
                ->pluck('cust_disc', 'product_id')
                ->toArray();
        }

        $results = $products->getCollection()->flatMap(function ($p) use ($term, $custDiscounts, $allowZero) {
            $stockPieces = (float) ($p->warehouse_stocks_sum_total_pieces ?? 0);
            $ppb = $p->pieces_per_box > 0 ? $p->pieces_per_box : 1;
            $custDisc = (float)($custDiscounts[$p->id] ?? 0);
            $saleDisc = (float)($p->sale_discount_percent ?? 0);
            if ($saleDisc <= 0 && $custDisc > 0) {
                $saleDisc = $custDisc;
            }

            $unitName = $p->unit->name ?? match($p->size_mode) {
                'by_kg' => 'Kg',
                'by_gm' => 'Gm',
                'by_ton' => 'Ton',
                'by_meter' => 'Meter',
                'by_feet' => 'Ft',
                'by_cartons' => 'Carton',
                'by_size' => 'M²',
                default => 'Pcs',
            };

            $stockDisplay = $stockPieces > 0 ? (round($stockPieces) . ' Pcs') : '0 Pcs';
            if ($p->size_mode === 'by_kg') {
                $s = (float) $stockPieces;
                $stockDisplay = $s < 1 && $s > 0 ? "{$s} Kg (" . round($s * 1000) . " Gm)" : "{$s} Kg";
            }

            $variants = [];
            if ($p->color) {
                try {
                    $parsed = is_string($p->color) ? json_decode($p->color, true) : $p->color;
                    if (is_array($parsed) && count($parsed) > 0) {
                        $normalized = [];
                        foreach ($parsed as $vRow) {
                            if (!is_array($vRow)) continue;
                            if (empty($vRow['name']) && !empty($vRow['variant_name'])) {
                                $vRow['name'] = $vRow['variant_name'];
                            } elseif (empty($vRow['name']) && (!empty($vRow['color']) || !empty($vRow['size']))) {
                                $vRow['name'] = trim(($vRow['color'] ?? '') . ' ' . ($vRow['size'] ?? ''));
                            }
                            if (!empty($vRow['name'])) {
                                $normalized[] = $vRow;
                            }
                        }
                        $variants = $normalized;
                    }
                } catch (\Exception $e) {}
            }

            if (count($variants) > 0) {
                $cacheKey = 'prod_var_search_' . $p->id . '_' . ((int)$stockPieces) . '_az_' . ($allowZero ? '1' : '0') . '_' . substr(md5((string)$p->color . '|' . (string)$p->weight_per_piece . '|' . (string)$p->pieces_per_box), 0, 8);
                $allExpanded = Cache::remember($cacheKey, 60, function() use ($p, $variants, $unitName, $stockPieces, $ppb, $custDisc, $allowZero) {
                // Fetch all sales and returns for this product to distribute
                $salesList = DB::table('sale_items')
                    ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
                    ->where('sale_items.product_id', $p->id)
                    ->whereIn('sales.sale_status', ['posted', 'returned'])
                    ->select('sale_items.total_pieces', 'sale_items.color')
                    ->get();

                // Fetch confirmed web sales
                $webSalesList = DB::table('ecommerce_order_items as eoi')
                    ->join('ecommerce_orders as eo', 'eo.id', '=', 'eoi.ecommerce_order_id')
                    ->where('eoi.product_id', $p->id)
                    ->where('eo.is_stock_deducted', 1)
                    ->select('eoi.quantity as total_pieces', 'eoi.color', 'eoi.size')
                    ->get();

                $salesListArray = $salesList->toArray();
                foreach ($webSalesList as $wItem) {
                    $salesListArray[] = (object) [
                        'total_pieces' => $wItem->total_pieces,
                        'color' => json_encode([
                            'color' => $wItem->color ?: '-',
                            'size' => $wItem->size ?: '-'
                        ])
                    ];
                }
                $salesList = collect($salesListArray);

                $returnsList = DB::table('sale_return_items as sri')
                    ->join('sale_returns as sr', 'sr.id', '=', 'sri.sale_return_id')
                    ->where('sri.product_id', $p->id)
                    ->select('sri.qty', 'sri.color', 'sr.sale_id')
                    ->get();

                $saleIds = $returnsList->pluck('sale_id')->unique()->toArray();
                $saleItemsMap = [];
                if (!empty($saleIds)) {
                    $siList = DB::table('sale_items')
                        ->whereIn('sale_id', $saleIds)
                        ->where('product_id', $p->id)
                        ->select('sale_id', 'color')
                        ->get();
                    foreach ($siList as $si) {
                        $saleItemsMap[$si->sale_id][] = $si->color;
                    }
                }

                // Fetch all approved/returned purchases
                $purchasesList = DB::table('purchase_items as pi')
                    ->join('purchases as pur', 'pur.id', '=', 'pi.purchase_id')
                    ->where('pi.product_id', $p->id)
                    ->whereIn('pur.status_purchase', ['approved', 'Returned', 'Partial'])
                    ->select('pi.qty', 'pi.unit', 'pi.pieces_per_box', 'pi.boxes_qty', 'pi.loose_qty', 'pi.color')
                    ->get();

                // Fetch all purchase returns
                $purchaseReturnsList = DB::table('purchase_return_items as pri')
                    ->where('pri.product_id', $p->id)
                    ->select('pri.qty', 'pri.color')
                    ->get();

                $expanded = [];
                foreach ($variants as $v) {
                    $size = (isset($v['size']) && $v['size'] !== '-') ? " {$v['size']}" : '';
                    $color = (isset($v['color']) && $v['color'] !== '-') ? " ({$v['color']})" : '';
                    $rawVName = trim($v['name'] ?? '');
                    if (!empty($rawVName)) {
                        if (stripos($rawVName, $p->item_name) !== false) {
                            $vName = $rawVName;
                        } else {
                            $vName = $p->item_name . ' ' . $rawVName;
                        }
                    } else {
                        $vName = $p->item_name;
                    }
                    $vName = trim($vName . $size . $color);
                    
                    $vUnitName = $v['unit'] ?? $unitName;
                    $isCartonMode = (in_array($p->size_mode, ['by_cartons', 'by_bandal']) || strtolower($vUnitName) === 'carton');
                    $vPpb = (float) ($p->pieces_per_box ?? 1);
                    if ($isCartonMode) {
                        $vConv = (float) ($v['conv_factor'] ?? 0);
                        if ($vConv > 1 || ($vConv > 0 && $vPpb <= 1)) {
                            $vPpb = $vConv;
                        }
                    }
                    if ($vPpb <= 0) $vPpb = 1;

                    $vBalance = 0;

                    if (isset($v['conv_factor']) && $p->size_mode === 'by_kg') {
                        // Weight Unit: Calculate integer pieces based on total Kg divided by conversion factor
                        $factor = (float) $v['conv_factor'];
                        $factor = $factor > 0 ? $factor : 1;
                        if ($factor == 1) {
                            $vBalance = max(0, $stockPieces);
                        } else {
                            $vBalance = (int) floor(max(0, $stockPieces) / $factor);
                        }
                    } else {
                        // Initial Stock in Pieces
                        $vRawStock = (string) ($v['stock'] ?? '0');
                        if ($isCartonMode && $vPpb >= 1) {
                            if (strpos($vRawStock, '.') !== false) {
                                $parts = explode('.', $vRawStock);
                                $boxes = (int) ($parts[0] ?? 0);
                                $looseP = (int) ($parts[1] ?? 0);
                                $initial = ($boxes * $vPpb) + $looseP;
                            } else {
                                $initial = (float) $vRawStock * $vPpb;
                            }
                        } else {
                            $initial = (float) $vRawStock;
                        }

                        // Calculate Purchased variant qty
                        $purchased = 0;
                        foreach ($purchasesList as $pItem) {
                            if ($this->matchSaleItemToVariant($pItem, $v)) {
                                $pUnit = strtolower(trim($pItem->unit ?? ''));
                                $itemPPB = (float) ($pItem->pieces_per_box > 0 ? $pItem->pieces_per_box : $vPpb);
                                if ($itemPPB <= 0) $itemPPB = 1;

                                if (in_array($pUnit, ['carton', 'ctn', 'box', 'bandal', 'bundal', 'bndl'])) {
                                    if (isset($pItem->boxes_qty) && ($pItem->boxes_qty > 0 || $pItem->loose_qty > 0)) {
                                        $pPieces = (((int) $pItem->boxes_qty) * $itemPPB) + ((int) $pItem->loose_qty);
                                    } else {
                                        [$b, $l] = \App\Http\Controllers\PurchaseController::parseCartonQty($pItem->qty);
                                        $pPieces = ($b * $itemPPB) + $l;
                                    }
                                } elseif (in_array($pUnit, ['gm', 'g'])) {
                                    $pPieces = ((float) $pItem->qty) / 1000.0;
                                } else {
                                    $pPieces = (float) $pItem->qty;
                                }

                                $purchased += $pPieces;
                            }
                        }

                        // Calculate Purchase Returned variant qty
                        $pReturned = 0;
                        foreach ($purchaseReturnsList as $prItem) {
                            if ($this->matchSaleItemToVariant($prItem, $v)) {
                                $pReturned += (float) $prItem->qty;
                            }
                        }
                        
                        // Calculate Sold variant qty
                        $sold = 0;
                        foreach ($salesList as $sItem) {
                            if ($this->matchSaleItemToVariant($sItem, $v)) {
                                $sold += (float) $sItem->total_pieces;
                            }
                        }

                        // Calculate Returned variant qty
                        $returnedQty = 0;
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
                                $returnedQty += (float) $rItem->qty;
                            }
                        }

                        $vBalance = max(0, $initial + $purchased - $sold + $returnedQty - $pReturned);
                    }

                    $vStockDisplay = $vBalance;

                    if (isset($v['conv_factor']) && $p->size_mode === 'by_kg') {
                        $factor = (float) $v['conv_factor'];
                        if ($factor != 1 && !isset($v['unit'])) {
                            $vUnitName = 'Pcs';
                        }
                        
                        if ($factor == 1) {
                            if ($vBalance < 0.001) {
                                $vStockDisplay = "0 {$vUnitName} (0 Gm)";
                            } elseif ($vBalance < 1 && $vBalance > 0) {
                                $gmVal = (int) round($vBalance * 1000);
                                $vStockDisplay = "{$vBalance} {$vUnitName} ({$gmVal} Gm)";
                            } else {
                                $vStockDisplay = "{$vBalance} {$vUnitName}";
                            }
                        } else {
                            $pcsCount = (int) floor($vBalance);
                            $vStockDisplay = "{$pcsCount}";
                        }
                    } else {
                        $vStockDisplay = round($vBalance) . " Pcs";
                    }

                    $v['current_stock'] = $vStockDisplay;
                    $variantJson = json_encode($v);

                    $vBarcode = $v['barcode'] ?? $v['hs_code'] ?? $p->barcode_path ?? '';
                    $vHsCode = $v['barcode'] ?? $v['hs_code'] ?? $p->hs_code ?? '';

                    $vSaleDisc = (float)($v['sale_discount_percent'] ?? 0);
                    if ($vSaleDisc <= 0 && $custDisc > 0) {
                        $vSaleDisc = $custDisc;
                    }
                    
                    // Completely skip variants that have 0 or negative stock unless zero stock allowed (e.g. Purchase/Returns)
                    if (!$allowZero && $vBalance <= 0) {
                        continue;
                    }

                    $vSizeClean = (isset($v['size']) && trim((string)$v['size']) !== '' && trim((string)$v['size']) !== '-')
                        ? trim((string)$v['size'])
                        : '';
                    $parsedVGrams = !in_array($p->size_mode, ['by_kg', 'by_gm', 'by_ton'])
                        ? $this->parseSizeWeightInGrams($vSizeClean)
                        : 0;
                    $nameGrams = !in_array($p->size_mode, ['by_kg', 'by_gm', 'by_ton'])
                        ? $this->extractWeightFromNameGrams($vName . ' ' . ($p->item_name ?? ''))
                        : 0;
                    $rawWpp = (float)($v['weight_per_piece'] ?? $p->weight_per_piece ?? 0);
                    if ($parsedVGrams > 0) {
                        $resolvedVWeight = $parsedVGrams;
                    } elseif ($nameGrams > 0 && ($rawWpp <= 0 || abs($rawWpp - 1000.0) < 0.0001)) {
                        $resolvedVWeight = $nameGrams;
                    } else {
                        $resolvedVWeight = $rawWpp;
                    }

                    $expanded[] = [
                        'id' => $p->id . '|variant|' . base64_encode($variantJson),
                        'text' => $vName." (SKU: {$p->item_code})",
                        'sku' => $p->item_code ?? '',
                        'barcode' => $vBarcode,
                        'stock' => $vStockDisplay,
                        'stock_pieces' => $vBalance,
                        'disabled' => false,
                        'name' => $vName,
                        'product_name' => $p->item_name ?? '',
                        'size_mode' => $p->size_mode,
                        'unit_name' => $vUnitName,
                        'pieces_per_box' => $vPpb,
                        'ppb' => $vPpb,
                        'trade_price' => (float)($v['purch_price'] ?? $p->trade_price ?? $p->purchase_price_per_piece ?? 0),
                        'retail_price' => (float)($v['sale_price'] ?? $p->retail_price ?? $p->sale_price_per_piece ?? 0),
                        'retail_price_per_box' => ((float)($v['sale_price'] ?? $p->retail_price ?? $p->sale_price_per_piece ?? 0) * $vPpb),
                        'trade_price_per_box' => ((float)($v['purch_price'] ?? $p->trade_price ?? $p->purchase_price_per_piece ?? 0) * $vPpb),
                        'hs_code' => $vHsCode,
                        'is_third_schedule' => (bool) ($p->taxType ? $p->taxType->isThirdSchedule() : ($p->is_third_schedule ?? false)),
                        'is_exempt' => (bool) ($p->taxType && ($p->taxType->code === '0001' || stripos($p->taxType->title, 'exempt') !== false || (!$p->taxType->st_sale_active && !$p->taxType->isThirdSchedule()))),
                        'tax_type_id' => $p->tax_type_id,
                        'tax_type_code' => $p->taxType->code ?? '',
                        'tax_type_title' => $p->taxType->title ?? '',
                        'tax_purchase_gst' => $p->taxType ? $p->taxType->getPurchaseGstRate() : ($p->is_third_schedule ? 18.0 : 18.0),
                        'tax_purchase_adv' => $p->taxType ? $p->taxType->getPurchaseAdvTaxRate() : 0.10,
                        'tax_sale_gst' => $p->taxType ? $p->taxType->getSaleGstRate() : ($p->sales_tax ?? 18.0),
                        'tax_sale_adv_filer' => $p->taxType ? (float)$p->taxType->adv_tax_sale_filer_rate : 0.50,
                        'tax_sale_adv_non_filer' => $p->taxType ? (float)$p->taxType->adv_tax_sale_non_filer_rate : 2.50,
                        'tax_sale_further_tax' => $p->taxType ? $p->taxType->getSaleFurtherTaxRate() : 0.0,
                        'has_further_tax' => $p->taxType ? ($p->taxType->unreg_st_active && in_array($p->taxType->unreg_st_applied_on, ['sales', 'both'])) : false,
                        'tax_applied_on' => $p->taxType->tax_applied_on ?? ($p->is_third_schedule ? 'retail_value' : 'trade_value'),
                        'wholesale_price' => $v['wholesale_price'] ?? $p->wholesale_price ?? 0,
                        'weight_per_piece' => $resolvedVWeight,
                        'piece_size' => $vSizeClean !== ''
                            ? $vSizeClean
                            : ($resolvedVWeight > 0 ? ($resolvedVWeight . 'gm') : ''),
                        'purchase_price_per_piece' => $v['purch_price'] ?? $p->purchase_price_per_piece ?? 0,
                        'purchase_price_per_box' => ($v['purch_price'] ?? $p->purchase_price_per_piece ?? 0) * $vPpb,
                        'purchase_price_per_m2' => $p->purchase_price_per_m2 ?? 0,
                        'sale_discount_percent' => $vSaleDisc,
                        'customer_disc_percent' => $custDisc,
                        'purchase_discount_percent' => (float)($v['purchase_discount_percent'] ?? 0),
                        'variant_data' => base64_encode($variantJson),
                        'tracking_type' => $p->tracking_type ?? 'simple'
                    ];
                }
                return $expanded;
                });

                if ($term !== '') {
                    $cleanTerm = strtolower(trim($term));
                    $words = array_values(array_filter(explode(' ', $cleanTerm)));

                    return collect($allExpanded)->filter(function ($item) use ($cleanTerm, $words, $p) {
                        $variantName = $item['name'] ?? '';
                        $productName = $p->item_name ?? '';
                        $sku = $item['sku'] ?? $p->item_code ?? '';
                        $barcode = $item['barcode'] ?? $item['hs_code'] ?? $p->barcode_path ?? '';
                        $text = $item['text'] ?? '';
                        $variantExtra = '';
                        if (!empty($item['variant_data'])) {
                            try {
                                $vd = json_decode(base64_decode($item['variant_data']), true);
                                if (is_array($vd)) {
                                    $variantExtra = ($vd['name'] ?? '') . ' ' . ($vd['size'] ?? '') . ' ' . ($vd['color'] ?? '') . ' ' . ($vd['barcode'] ?? '') . ' ' . ($vd['model'] ?? '');
                                }
                            } catch (\Exception $e) {}
                        }

                        $combined = strtolower("{$productName} {$variantName} {$text} {$sku} {$barcode} {$variantExtra}");

                        if (str_contains($combined, $cleanTerm)) {
                            return true;
                        }

                        if (count($words) > 1) {
                            foreach ($words as $w) {
                                if (!str_contains($combined, $w)) {
                                    return false;
                                }
                            }
                            return true;
                        }

                        return false;
                    })->values()->all();
                }

                return $allExpanded;
            }

            // Simple product (no variants)
            if ($term !== '') {
                $cleanTerm = strtolower(trim($term));
                $words = array_values(array_filter(explode(' ', $cleanTerm)));

                $combined = strtolower(($p->item_name ?? '') . ' ' . ($p->item_code ?? '') . ' ' . ($p->hs_code ?? '') . ' ' . ($p->barcode_path ?? '') . ' ' . ($p->model ?? ''));

                $match = str_contains($combined, $cleanTerm);
                if (!$match && count($words) > 1) {
                    $allWords = true;
                    foreach ($words as $w) {
                        if (!str_contains($combined, $w)) {
                            $allWords = false;
                            break;
                        }
                    }
                    $match = $allWords;
                }

                if (!$match) {
                    return [];
                }
            }

            // Completely skip simple products that have 0 or negative stock unless zero stock allowed (e.g. Purchase/Returns)
            if (!$allowZero && $stockPieces <= 0) {
                return [];
            }

            return [[
                'id' => $p->id,
                'text' => $p->item_name." (SKU: {$p->item_code})",
                'sku' => $p->item_code ?? '',
                'barcode' => $p->barcode_path ?? $p->hs_code ?? '',
                'stock' => $stockDisplay,
                'stock_pieces' => $stockPieces,
                'disabled' => false,
                'name' => $p->item_name,
                'size_mode' => $p->size_mode,
                'unit_name' => $unitName,
                'pieces_per_box' => $ppb,
                'ppb' => $ppb,
                'trade_price' => (float)($p->trade_price ?: ($p->purchase_price_per_piece ?? 0)),
                'retail_price' => (float)($p->retail_price ?: ($p->sale_price_per_piece ?? 0)),
                'retail_price_per_box' => (float)($p->sale_price_per_box ?: (($p->retail_price ?: $p->sale_price_per_piece ?: 0) * $ppb)),
                'trade_price_per_box' => (float)($p->purchase_price_per_box ?: (($p->trade_price ?: $p->purchase_price_per_piece ?: 0) * $ppb)),
                'hs_code' => $p->hs_code ?? '',
                'is_third_schedule' => (bool) ($p->taxType ? $p->taxType->isThirdSchedule() : ($p->is_third_schedule ?? false)),
                'is_exempt' => (bool) ($p->taxType && ($p->taxType->code === '0001' || stripos($p->taxType->title, 'exempt') !== false || (!$p->taxType->st_sale_active && !$p->taxType->isThirdSchedule()))),
                'tax_type_id' => $p->tax_type_id,
                'tax_type_code' => $p->taxType->code ?? '',
                'tax_type_title' => $p->taxType->title ?? '',
                'tax_purchase_gst' => $p->taxType ? $p->taxType->getPurchaseGstRate() : ($p->is_third_schedule ? 18.0 : 18.0),
                'tax_purchase_adv' => $p->taxType ? $p->taxType->getPurchaseAdvTaxRate() : 0.10,
                'tax_sale_gst' => $p->taxType ? $p->taxType->getSaleGstRate() : ($p->sales_tax ?? 18.0),
                'tax_sale_adv_filer' => $p->taxType ? (float)$p->taxType->adv_tax_sale_filer_rate : 0.50,
                'tax_sale_adv_non_filer' => $p->taxType ? (float)$p->taxType->adv_tax_sale_non_filer_rate : 2.50,
                'tax_sale_further_tax' => $p->taxType ? $p->taxType->getSaleFurtherTaxRate() : 0.0,
                'has_further_tax' => $p->taxType ? ($p->taxType->unreg_st_active && in_array($p->taxType->unreg_st_applied_on, ['sales', 'both'])) : false,
                'tax_applied_on' => $p->taxType->tax_applied_on ?? ($p->is_third_schedule ? 'retail_value' : 'trade_value'),
                'wholesale_price' => $p->wholesale_price ?? 0,
                'weight_per_piece' => (($rawSimpleWpp = (float)($p->weight_per_piece ?? 0)) > 0 && !(abs($rawSimpleWpp - 1000.0) < 0.0001 && $this->extractWeightFromNameGrams($p->item_name) > 0))
                    ? $rawSimpleWpp
                    : $this->extractWeightFromNameGrams($p->item_name),
                'piece_size' => (($resolvedSimpleWpp = (($rawSimpleWpp > 0 && !(abs($rawSimpleWpp - 1000.0) < 0.0001 && $this->extractWeightFromNameGrams($p->item_name) > 0)) ? $rawSimpleWpp : $this->extractWeightFromNameGrams($p->item_name))) > 0 ? ($resolvedSimpleWpp . 'gm') : ''),
                'purchase_price_per_piece' => $p->purchase_price_per_piece ?? 0,
                'purchase_price_per_box' => $p->purchase_price_per_box ?? (($p->purchase_price_per_piece ?? 0) * $ppb),
                'purchase_price_per_m2' => $p->purchase_price_per_m2 ?? 0,
                'sale_discount_percent' => $saleDisc,
                'customer_disc_percent' => $custDisc,
                'purchase_discount_percent' => $p->purchase_discount_percent ?? 0,
                'variant_data' => '',
                'tracking_type' => $p->tracking_type ?? 'simple'
            ]];
        });

        $responsePayload = [
            'results' => $results,
            'pagination' => ['more' => $products->hasMorePages()],
        ];

        if ($term === '') {
            \Illuminate\Support\Facades\Cache::put('products_ajax_default_page_' . $page, $responsePayload, 60);
        }

        return response()->json($responsePayload)->header('Cache-Control', 'public, max-age=60');
    }

    // ===== Product search (general) =====
    public function searchProducts(Request $request)
    {
        $term = $request->get('q', '');

        $products = Product::with('category_relation', 'sub_category_relation', 'brand')
            ->withSum('warehouseStocks', 'total_pieces')
            ->where('is_active', true) /* Only active products */
            ->when($term, function ($query) use ($term) {
                $query->where('item_name', 'like', "%{$term}%")
                    ->orWhere('item_code', 'like', "%{$term}%")
                    ->orWhere('hs_code', 'like', "%{$term}%")
                    ->orWhere('barcode_path', 'like', "%{$term}%")
                    ->orWhere('color', 'like', "%{$term}%")
                    ->orWhere('model', 'like', "%{$term}%")
                    ->orWhereHas('category_relation', fn ($q) => $q->where('name', 'like', "%{$term}%"))
                    ->orWhereHas('sub_category_relation', fn ($q) => $q->where('name', 'like', "%{$term}%"))
                    ->orWhereHas('brand', fn ($q) => $q->where('name', 'like', "%{$term}%"));
            })
            ->limit(500) // limit for performance
            ->get();

        return response()->json($products->map(function ($p, $key) {
            $stockPieces = (float) ($p->warehouse_stocks_sum_total_pieces ?? 0);

            // Calculate Stock Display (Boxes vs Pieces)
            $stockDisplay = $stockPieces;
            $ppb = $p->pieces_per_box > 0 ? $p->pieces_per_box : 1;

            if ((in_array($p->size_mode, ['by_cartons', 'by_bandal']) || $p->size_mode === 'by_size') && $p->pieces_per_box > 0) {
                $boxes = floor($stockPieces / $ppb);
                $loose = $stockPieces % $ppb;
                $stockDisplay = $loose > 0 ? "$boxes.$loose" : $boxes;
            }

            return [
                'id' => $p->id,
                'item_code' => $p->item_code,
                'item_name' => $p->item_name,
                'image' => $p->image ? asset('uploads/products/'.$p->image) : null,
                'category_name' => $p->category_relation->name ?? '-',
                'sub_category_name' => $p->sub_category_relation->name ?? '-',
                'height' => $p->height ?? null,
                'width' => $p->width ?? null,
                'pieces_per_box' => $ppb,
                'size_mode' => $p->size_mode,
                'stock' => $stockDisplay,
                'trade_price' => $p->trade_price ?: ($p->purchase_price_per_piece ?? 0),
                'total_m2' => number_format($p->total_m2 ?? 0, 2),
                'price_per_m2' => number_format($p->price_per_m2 ?? 0, 2),
                'total_price' => number_format($p->total_price ?? 0, 2),
                'brand_name' => $p->brand->name ?? '-',
            ];
        }));
    }

    // ===== List page =====
    public function product(Request $request)
    {
        $query = Product::with([
            'category_relation',
            'sub_category_relation',
            'unit',
            'brand',
            'taxType',
        ])->withSum('warehouseStocks', 'total_pieces');

        // ── Filters ──
        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('item_name', 'like', "%$s%")
                  ->orWhere('item_code', 'like', "%$s%")
                  ->orWhere('hs_code', 'like', "%$s%")
                  ->orWhere('barcode_path', 'like', "%$s%");
            });
        }

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        if ($request->filled('brand_id')) {
            $query->where('brand_id', $request->brand_id);
        }

        if ($request->filled('status')) {
            $query->where('is_active', $request->status === 'active' ? 1 : 0);
        }

        $products   = $query->latest()->paginate(20)->withQueryString();
        $categories = Category::orderBy('name')->get();
        $brands     = Brand::orderBy('name')->get();

        return view('admin_panel.product.index', compact('products', 'categories', 'brands'));
    }

    public function productview($id)
    {
        $product = Product::with([
            'category_relation',
            'sub_category_relation',
            'brand',
            'unit',
            'warehouseStocks',
        ])->find($id);

        if (! $product) {
            return response()->json(['error' => 'Product not found'], 404);
        }

        // Calculate derived fields
        $totalPieces = $product->warehouseStocks->sum('total_pieces');
        $ppb = $product->pieces_per_box > 0 ? $product->pieces_per_box : 1;

        $boxes = 0;
        $loose = 0;

        if (in_array($product->size_mode, ['by_cartons', 'by_bandal']) || $product->size_mode === 'by_size') {
            $boxes = floor($totalPieces / $ppb);
            $loose = $totalPieces % $ppb;
        } else {
            // For by_pieces, boxes is essentially the piece count if we treat it largely
            // But strict interpretation:
            $boxes = $totalPieces;
            $loose = 0;
        }

        // Append these purely for the view (not saved in DB)
        $product->setAttribute('calculated_total_stock_qty', $totalPieces);
        $product->setAttribute('calculated_boxes_quantity', $boxes);
        $product->setAttribute('calculated_loose_pieces', $loose);

        return response()->json($product);
    }

    // //////////////////////

    // /////////////////////////

    // ===== Create page =====
    public function view_store()
    {
        $categories = Category::select('id', 'name')->get();
        $units = Unit::select('id', 'name')->get();
        $brands = Brand::select('id', 'name')->get();
        $taxTypes = \App\Models\TaxType::active()->orderBy('code')->get();

        return view('admin_panel.product.create', compact('categories', 'units', 'brands', 'taxTypes'));
    }

    // ===== Dependent subcategories =====
    public function getSubcategories($category_id)
    {
        $subcategories = Subcategory::where('category_id', $category_id)->get();

        return response()->json($subcategories);
    }

    public function getAllSubcategoriesJson()
    {
        return response()->json(Subcategory::orderBy('name')->get(['id', 'name']));
    }

    public function getCategoriesJson()
    {
        return response()->json(Category::orderBy('name')->get(['id', 'name']));
    }

    public function getBrandsJson()
    {
        return response()->json(Brand::orderBy('name')->get(['id', 'name']));
    }

    // ===== Barcode =====
    public function generateBarcode(Request $request)
    {
        $barcodeNumber = $request->filled('code') ? $request->code : rand(100000000000, 999999999999);
        $barcodePNG = (new DNS1D)->getBarcodePNG($barcodeNumber, 'C39', 3, 50);
        $barcodeImage = 'data:image/png;base64,'.$barcodePNG;

        return response()->json([
            'barcode_number' => $barcodeNumber,
            'barcode_image' => $barcodeImage,
        ]);
    }

    // ===== Store product =====
    // ===== Store product =====
    public function store_product(Request $request)
    {
        if (! Auth::id()) {
            return $request->wantsJson()
                ? response()->json(['status' => 'error', 'message' => 'Unauthorized'], 401)
                : redirect()->route('login');
        }

        // 1. Validate
        $validation = $this->validateProductRequest($request);
        if ($validation->fails()) {
            if ($request->wantsJson()) {
                return response()->json(['status' => 'error', 'errors' => $validation->errors()], 422);
            }

            return redirect()->back()->withErrors($validation)->withInput();
        }

        $mode = $request->size_mode;

        // Initialize variables
        $height = 0;
        $width = 0;
        $piecesPerBox = 0;
        $boxesQuantity = 0;
        $loosePieces = 0;
        $pieceQuantity = 0;

        $totalM2 = 0;
        $totalStockQty = 0;
        $m2PerPiece = 0;
        $piecesPerM2 = 0; // New: How many pieces fit in 1 m²

        // Pricing Vars
        $pricePerM2 = 0;
        $purchasePricePerM2 = 0;

        $salePricePerBox = 0;
        $purchasePricePerPiece = 0;
        $purchasePricePerBox = 0;
        $salePricePerPiece = 0;

        $totalPrice = 0;
        $totalPurchasePrice = 0;

        if ($mode === 'by_size') {
            // By Size Mode
            $height = (float) $request->height;
            $width = (float) $request->width;
            $piecesPerBox = (int) $request->pieces_per_box;
            $boxesQuantity = (int) $request->boxes_quantity;
            // No loose pieces in by_size usually, but if needed add here

            // Pricing inputs
            $pricePerM2 = (float) $request->price_per_m2;
            $purchasePricePerM2 = (float) $request->purchase_price_per_m2;

            $m2PerPiece = ($height * $width) / 10000;
            $m2PerBox = $m2PerPiece * $piecesPerBox;
            $totalM2 = $m2PerBox; // Storing m2 per box as requested instead of total stock m2

            // Store m2 per piece (0.72) directly as requested, even though column name is pieces_per_m2
            $piecesPerM2 = $m2PerPiece;

            $totalStockQty = $boxesQuantity * $piecesPerBox; // Store in Pieces

            // Prices calculated from m²
            $salePricePerPiece = $m2PerPiece * $pricePerM2;
            $salePricePerBox = $m2PerBox * $pricePerM2;
            $purchasePricePerPiece = $m2PerPiece * $purchasePricePerM2;
            $purchasePricePerBox = $m2PerBox * $purchasePricePerM2;

        } elseif (in_array($mode, ['by_cartons', 'by_bandal'])) {
            // By Cartons Mode
            $piecesPerBox = (int) $request->pieces_per_box;
            if ($piecesPerBox <= 0) $piecesPerBox = 1;
            
            $boxesQuantityRaw = (string) $request->boxes_quantity;
            $loosePieces = (int) $request->loose_pieces;
            
            if (strpos($boxesQuantityRaw, '.') !== false) {
                $parts = explode('.', $boxesQuantityRaw);
                $boxesQuantity = (int)($parts[0] ?? 0);
                $looseFromDec = (int)($parts[1] ?? 0);
                $totalStockQty = ($piecesPerBox * $boxesQuantity) + $looseFromDec + $loosePieces;
            } else {
                $boxesQuantity = (int) $request->boxes_quantity;
                $totalStockQty = ($piecesPerBox * $boxesQuantity) + $loosePieces;
            }

            $inputSalePc = (float) $request->sale_price_per_box;
            $inputPurchPc = (float) $request->purchase_price_per_piece;

            $salePricePerPiece = $inputSalePc;
            $salePricePerBox = round($inputSalePc * $piecesPerBox, 2);

            $purchasePricePerPiece = $inputPurchPc;
            $purchasePricePerBox = round($inputPurchPc * $piecesPerBox, 2);

        } else {
            // Treat by_pieces, by_kg, by_meter, by_gm as piece-based mode
            $pieceQuantity = (int) $request->piece_quantity;
            $piecesPerBox = 1;
            $boxesQuantity = $pieceQuantity;
            $totalStockQty = $pieceQuantity;

            $inputSalePc = (float) $request->sale_price_per_box;
            $inputPurchPc = (float) $request->purchase_price_per_piece;

            $salePricePerPiece = $inputSalePc;
            $salePricePerBox = $inputSalePc;
            $purchasePricePerPiece = $inputPurchPc;
            $purchasePricePerBox = $inputPurchPc;
        }

        $userId = Auth::id();

        // Auto item_code
        $lastProduct = Product::orderBy('id', 'desc')->first();
        $nextCode = $lastProduct ? ('ITEM-'.str_pad($lastProduct->id + 1, 4, '0', STR_PAD_LEFT)) : 'ITEM-0001';

        // Image upload
        if ($request->hasFile('image')) {
            $file = $request->file('image');
            $filename = time().'.'.$file->getClientOriginalExtension();
            $file->move(public_path('uploads/products'), $filename);
            $imagePath = $filename;
        } else {
            $imagePath = null;
        }

        $product = null;
        DB::transaction(function () use ($request, $userId, $nextCode, $imagePath, $mode, $height, $width, $piecesPerBox, $boxesQuantity,
            $totalM2, $pricePerM2, $purchasePricePerM2, $totalStockQty, $piecesPerM2,
            $salePricePerPiece, $salePricePerBox, $purchasePricePerPiece, $purchasePricePerBox, &$product) {

            $variants = [];
            $saleDiscountPercent = (float) ($request->sale_discount_percent ?? 0);
            $purchaseDiscountPercent = (float) ($request->purchase_discount_percent ?? 0);
            if ($request->has('variant_name')) {
                $names = $request->variant_name;
                $sizes = $request->variant_size;
                $colors = $request->variant_color;
                $stocks = $request->variant_stock;
                $sale_prices = $request->variant_sale_price;
                $wholesale_prices = $request->variant_wholesale_price;
                $weight_factors = $request->variant_weight_per_piece;
                $purch_prices = $request->variant_purchase_price;
                $sale_discounts = $request->variant_sale_discount;
                $purch_discounts = $request->variant_purchase_discount;
                $alerts = $request->variant_alert_qty;
                $barcodes = $request->variant_barcode;
                $conv_factors = $request->variant_conv_factor;
                $is_bases = $request->variant_is_base;
                $units = $request->variant_unit;

                // Validate Conv Factors if Weight Unit is selected
                if (in_array($mode, ['by_kg', 'by_gm', 'by_ton'])) {
                    $factors = [];
                    $baseCount = 0;
                    for ($i = 0; $i < count($names); $i++) {
                        if (!empty($names[$i])) {
                            $factor = (float)($conv_factors[$i] ?? 0);
                            $isBase = (int)($is_bases[$i] ?? 0);
                            if ($factor <= 0) {
                                throw new \Exception("Conversion Factor must be greater than 0.");
                            }
                            if ($isBase === 1) {
                                $baseCount++;
                                if ($factor != 1) {
                                    throw new \Exception("Base variant must have Conversion Factor exactly equal to 1.");
                                }
                                // Base factor is not added to duplicate list
                            } else {
                                // Non‑base variant: ensure uniqueness
                                if (in_array((string)$factor, $factors, true)) {
                                    throw new \Exception("Duplicate Conversion Factor found: " . $factor);
                                }
                                $factors[] = (string)$factor;
                            }
                        }
                    }
                    if ($baseCount !== 1) {
                        throw new \Exception("Exactly one Base Variant is required for weight units.");
                    }
                }

                $variantStockSum = 0;
                $baseConvForCarton = null;
                for ($i = 0; $i < count($names); $i++) {
                    if (!empty($names[$i])) {
                        $vStockRaw = (string)($stocks[$i] ?? '0');
                        $vStock = (float)$vStockRaw;
                        $vConvFactor = (float)($conv_factors[$i] ?? 0);
                        $isBase = (int)($is_bases[$i] ?? 0);
                        if ($vConvFactor <= 0) $vConvFactor = 1;

                        if (in_array($mode, ['by_kg', 'by_gm', 'by_ton'])) {
                            if ($isBase === 1) {
                                $variantStockSum += $vStock;
                            }
                        } elseif (in_array($mode, ['by_cartons', 'by_bandal'])) {
                            if ($isBase === 1 || $baseConvForCarton === null) {
                                $baseConvForCarton = $vConvFactor;
                            }
                            if (strpos($vStockRaw, '.') !== false) {
                                $parts = explode('.', $vStockRaw);
                                $boxes = (int)($parts[0] ?? 0);
                                $loose = (int)($parts[1] ?? 0);
                                $variantStockSum += ($boxes * $vConvFactor) + $loose;
                            } else {
                                $variantStockSum += ($vStock * $vConvFactor);
                            }
                        } else {
                            $variantStockSum += $vStock;
                        }

                        $vSalePrice = (float)($sale_prices[$i] ?? 0);
                        $vPurchPrice = (float)($purch_prices[$i] ?? 0);
                        $vWholesalePrice = (float)($wholesale_prices[$i] ?? 0);

                        // Price entered by user on product page is per 1 PCS. Carton price is multiplied by conversion factor.
                        $vSizeStr = trim((string)($sizes[$i] ?? '-'));
                        if (!in_array($mode, ['by_kg', 'by_gm', 'by_ton'])) {
                            $vWeightPerPiece = $this->parseSizeWeightInGrams($vSizeStr);
                        } else {
                            $vWeightPerPiece = (float)($weight_factors[$i] ?? 0);
                        }

                        $variants[] = [
                            'name' => $names[$i],
                            'size' => $vSizeStr !== '' ? $vSizeStr : '-',
                            'color' => $colors[$i] ?? '-',
                            'stock' => 0,
                            'sale_price' => $vSalePrice,
                            'wholesale_price' => $vWholesalePrice,
                            'weight_per_piece' => $vWeightPerPiece,
                            'purch_price' => $vPurchPrice,
                            'sale_discount_percent' => (float)($sale_discounts[$i] ?? 0),
                            'purchase_discount_percent' => (float)($purch_discounts[$i] ?? 0),
                            'alert' => $alerts[$i] ?? 0,
                            'barcode' => $barcodes[$i] ?? $request->hs_code ?? '',
                            'hs_code' => $barcodes[$i] ?? $request->hs_code ?? '',
                            'conv_factor' => $vConvFactor,
                            'is_base_variant' => $is_bases[$i] ?? 0,
                            'unit' => $units[$i] ?? 'Pcs',
                        ];
                    }
                }
                
                if (count($variants) > 0) {
                    $totalStockQty = 0;
                    if (in_array($mode, ['by_cartons', 'by_bandal']) && $baseConvForCarton) {
                        $piecesPerBox = (int)$baseConvForCarton;
                    }
                    $boxesQuantity = 0;

                    $baseVariant = collect($variants)->firstWhere('is_base_variant', 1) ?? $variants[0];
                    if ($baseVariant && (in_array($mode, ['by_cartons', 'by_bandal']) || strtolower($baseVariant['unit'] ?? '') === 'carton')) {
                        $salePricePerPiece = (float)($baseVariant['sale_price'] ?? 0);
                        $purchasePricePerPiece = (float)($baseVariant['purch_price'] ?? 0);
                        $purchasePricePerBox = round($purchasePricePerPiece * $piecesPerBox, 2);
                        $salePricePerBox = round($salePricePerPiece * $piecesPerBox, 2);
                    }
                }

                // Promote base-variant discounts to product-level so sale/purchase pages can fetch them
                $saleDiscountPercent = (float)($request->sale_discount_percent ?? 0);
                $purchaseDiscountPercent = (float)($request->purchase_discount_percent ?? 0);
                if (count($variants) > 0) {
                    $baseVariant = collect($variants)->firstWhere('is_base_variant', 1) ?? $variants[0];
                    if ($baseVariant) {
                        $saleDiscountPercent = (float)($baseVariant['sale_discount_percent'] ?? 0);
                        $purchaseDiscountPercent = (float)($baseVariant['purchase_discount_percent'] ?? 0);
                    }
                }
            }

            // Create product
            $resolvedWeightPerPiece = (float)($request->weight_per_piece ?? 0);
            if (!in_array($mode, ['by_kg', 'by_gm', 'by_ton']) && count($variants) > 0) {
                $baseVarWeight = collect($variants)->firstWhere('is_base_variant', 1)['weight_per_piece'] ?? ($variants[0]['weight_per_piece'] ?? 0);
                $resolvedWeightPerPiece = (float)$baseVarWeight;
            } elseif ($resolvedWeightPerPiece <= 0 && count($variants) > 0) {
                $baseVarWeight = collect($variants)->firstWhere('is_base_variant', 1)['weight_per_piece'] ?? ($variants[0]['weight_per_piece'] ?? 0);
                $resolvedWeightPerPiece = (float)$baseVarWeight;
            }

            $product = Product::create([
                'creater_id' => $userId,
                'category_id' => $request->category_id,
                'sub_category_id' => $request->sub_category_id,
                'item_code' => $nextCode,
                'item_name' => $request->product_name,
                'tracking_type' => $request->tracking_type ?? 'simple',
                'barcode_path' => $request->hs_code ?? $request->barcode_path ?? rand(100000000000, 999999999999),
                'unit_id' => $request->unit,
                'brand_id' => $request->brand_id,
                'model' => is_array($request->model) ? json_encode(array_values(array_filter($request->model))) : $request->model,
                'image' => $imagePath,
                'color' => count($variants) > 0 ? json_encode($variants) : ($request->color ? json_encode($request->color) : null),
                'purchase_discount_percent' => $purchaseDiscountPercent,
                'sale_discount_percent' => $saleDiscountPercent,
                'alert_quantity' => $request->alert_quantity,
                'alert_carton_quantity' => $request->alert_carton_quantity,

                // New Fields
                'size_mode' => $mode,
                'height' => $height,
                'width' => $width,
                'pieces_per_box' => $piecesPerBox,
                'pieces_per_m2' => $piecesPerM2,

                'total_m2' => $totalM2,

                // Prices
                'price_per_m2' => $pricePerM2,
                'purchase_price_per_m2' => $purchasePricePerM2,

                'sale_price_per_box' => $salePricePerBox,
                'sale_price_per_piece' => $salePricePerPiece,
                'wholesale_price' => $request->wholesale_price ?? 0,
                'weight_per_piece' => $resolvedWeightPerPiece,
                'purchase_price_per_piece' => $purchasePricePerPiece,
                'purchase_price_per_box' => $purchasePricePerBox,
                'hs_code' => $request->hs_code,
                'retail_price' => $request->filled('retail_price') ? (float)$request->retail_price : $salePricePerPiece,
                'trade_price' => $request->filled('trade_price') ? (float)$request->trade_price : $purchasePricePerPiece,
                'tax_type_id' => $request->tax_type_id ?: null,
                'is_third_schedule' => ($request->tax_type_id && ($tt = \App\Models\TaxType::find($request->tax_type_id)) && $tt->isThirdSchedule()) ? 1 : ($request->has('is_third_schedule') && in_array($request->is_third_schedule, ['1', 1, true, 'on']) ? 1 : 0),

                'is_part' => 0,
                'is_assembled' => 0,
                'is_web_visible' => $request->has('is_web_visible') ? 1 : 0,
                'show_on_homepage' => $request->has('show_on_homepage') ? 1 : 0,
                'auto_hide_out_of_stock' => $request->has('auto_hide_out_of_stock') ? 1 : 0,
                'promo_tag' => $request->promo_tag,
                'web_sale_price' => $request->web_sale_price,
                'meta_title' => $request->meta_title,
                'meta_description' => $request->meta_description,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $targetWh = null;
            if ($request->filled('warehouse_id')) {
                $targetWh = \App\Models\Warehouse::find($request->warehouse_id);
            }
            if (!$targetWh) {
                $targetWh = \App\Models\Warehouse::first() ?? \App\Models\Warehouse::create([
                    'warehouse_name' => 'Main Warehouse',
                    'location' => 'Main',
                ]);
            }

            // Calculate initial stock from batch quantities or serials if variant stock was 0
            $effectiveStockQty = (float) $totalStockQty;
            $batchSum = 0.0;
            if ($product->tracking_type === 'batch') {
                $batchNos = (array) $request->input('batch_no', []);
                $batchMfgs = (array) $request->input('batch_mfg_date', []);
                $batchExps = (array) $request->input('batch_expiry_date', []);
                $batchQtys = (array) $request->input('batch_qty', []);

                $hasAnyBatchRow = false;
                foreach ($batchNos as $idx => $bNo) {
                    $bNo = trim((string) $bNo);
                    $bQty = isset($batchQtys[$idx]) && $batchQtys[$idx] !== '' ? (float) $batchQtys[$idx] : 0;
                    if ($bNo === '' && $bQty <= 0) {
                        continue;
                    }
                    $hasAnyBatchRow = true;
                    $finalBatchNo = $bNo !== '' ? $bNo : ('BATCH-' . date('Ymd') . '-' . ($idx + 1));
                    \App\Models\ProductBatch::create([
                        'product_id' => $product->id,
                        'warehouse_id' => $targetWh->id,
                        'batch_no' => $finalBatchNo,
                        'mfg_date' => !empty($batchMfgs[$idx]) ? $batchMfgs[$idx] : null,
                        'expiry_date' => !empty($batchExps[$idx]) ? $batchExps[$idx] : null,
                        'qty' => $bQty,
                        'cost_price' => $product->purchase_price_per_piece ?? 0,
                        'remarks' => 'Created with Product',
                    ]);
                    $batchSum += $bQty;
                }

                // Fallback to legacy single initial_batch_* fields if no batch_no[] rows were posted
                if (!$hasAnyBatchRow && ($request->filled('initial_batch_no') || $effectiveStockQty > 0)) {
                    $initBatchNo = !empty($request->initial_batch_no) ? trim($request->initial_batch_no) : ('BATCH-' . date('Ymd'));
                    \App\Models\ProductBatch::create([
                        'product_id' => $product->id,
                        'warehouse_id' => $targetWh->id,
                        'batch_no' => $initBatchNo,
                        'mfg_date' => $request->initial_mfg_date ?: null,
                        'expiry_date' => $request->initial_expiry_date ?: null,
                        'qty' => $effectiveStockQty,
                        'cost_price' => $product->purchase_price_per_piece ?? 0,
                        'remarks' => 'Opening Stock Batch',
                    ]);
                }

                if ($effectiveStockQty <= 0 && $batchSum > 0) {
                    $effectiveStockQty = $batchSum;
                }
            }

            $serialCountAdded = 0;
            if ($product->tracking_type === 'serial' && !empty($request->initial_serials)) {
                $serialsRaw = is_array($request->initial_serials)
                    ? $request->initial_serials
                    : preg_split('/[\r\n,]+/', (string) $request->initial_serials);
                foreach ($serialsRaw as $sNum) {
                    $sNum = trim((string) $sNum);
                    if ($sNum !== '') {
                        \App\Models\ProductSerial::firstOrCreate([
                            'product_id' => $product->id,
                            'serial_number' => $sNum,
                        ], [
                            'warehouse_id' => $targetWh->id,
                            'status' => 'available',
                            'cost_price' => $product->purchase_price_per_piece ?? 0,
                            'remarks' => 'Opening Stock IMEI',
                        ]);
                        $serialCountAdded++;
                    }
                }
                if ($effectiveStockQty <= 0 && $serialCountAdded > 0) {
                    $effectiveStockQty = (float) $serialCountAdded;
                }
            }

            // Create Warehouse Stock
            $ppbInit = $piecesPerBox > 0 ? $piecesPerBox : 1;
            WarehouseStock::create([
                'warehouse_id' => $targetWh->id,
                'product_id' => $product->id,
                'quantity' => $effectiveStockQty > 0 ? round($effectiveStockQty / $ppbInit, 2) : 0,
                'total_pieces' => $effectiveStockQty,
                'remarks' => 'Product Created',
            ]);

            // Log Stock Movement (Initial)
            if ($effectiveStockQty > 0) {
                StockMovement::create([
                    'product_id' => $product->id,
                    'type' => 'adjustment',
                    'qty' => $effectiveStockQty,
                    'ref_type' => 'INIT',
                    'note' => 'Initial Stock',
                ]);
            }

            // Upload Website Gallery Images
            if ($request->hasFile('web_images')) {
                foreach ($request->file('web_images') as $index => $file) {
                    $fileName = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                    $file->move(public_path('uploads/products'), $fileName);
                    \App\Models\ProductWebImage::create([
                        'product_id' => $product->id,
                        'image_path' => $fileName,
                        'sort_order' => $index
                    ]);
                }
            }
        });

        $this->forgetProductSearchCache();

        if ($request->wantsJson()) {
            return response()->json([
                'status' => 'success',
                'message' => 'Product created successfully',
                'product_id' => $product ? $product->id : null,
                'product_name' => $request->product_name,
            ]);
        }

        return redirect()->back()->with('success', 'Product created successfully');
    }

    /*
    // ===== Parts search (for BOM modal) with real available qty =====
        public function searchPartName(Request $request)
    {
        $q = $request->get('q', '');

        $parts = Product::where('is_part', 1)
            ->leftJoin('stocks', 'stocks.product_id', '=', 'products.id')
            ->where(function ($x) use ($q) {
                $x->where('products.item_name', 'like', "%{$q}%")
                  ->orWhere('products.item_code', 'like', "%{$q}%");
            })
            ->groupBy('products.id', 'products.item_name', 'products.item_code', 'products.unit_id')
            ->selectRaw('products.id, products.item_name, products.item_code, products.unit_id, COALESCE(SUM(stocks.qty),0) as available_qty')
            ->limit(20)
            ->get();

        return response()->json($parts->map(function ($p) {
            return [
                'id'            => $p->id,
                'item_name'     => $p->item_name,
                'item_code'     => $p->item_code,
                'unit'          => optional(Unit::find($p->unit_id))->name ?? '',
                'available_qty' => (float)$p->available_qty,
            ];
        }));
    }
    */

    // ===== Update product =====
    public function update(Request $request, $id)
    {
        $userId = auth()->id();

        if ($request->wantsJson()) {
            $validation = $this->validateProductRequest($request);
            if ($validation->fails()) {
                return response()->json(['status' => 'error', 'errors' => $validation->errors()], 422);
            }
            $validated = $validation->validated();
        } else {
            $validation = $this->validateProductRequest($request);
            $validation->validate();
        }

        $mode = $request->size_mode;

        // Initialize variables (defaults)
        $height = 0;
        $width = 0;
        $piecesPerBox = 0;
        $boxesQuantity = 0;
        $loosePieces = 0;
        $pieceQuantity = 0;

        $totalM2 = 0;
        $totalStockQty = 0;
        $m2PerPiece = 0;
        $piecesPerM2 = 0; // New: How many pieces fit in 1 m²

        $pricePerM2 = 0;
        $purchasePricePerM2 = 0;

        $salePricePerPiece = 0;
        $salePricePerBox = 0;
        $purchasePricePerPiece = 0;
        $purchasePricePerBox = 0;

        $totalPrice = 0;
        $totalPurchasePrice = 0;

        if ($mode === 'by_size') {
            $height = (float) $request->height;
            $width = (float) $request->width;
            $piecesPerBox = (int) $request->pieces_per_box;
            $boxesQuantity = (int) $request->boxes_quantity;

            // Pricing
            $pricePerM2 = (float) $request->price_per_m2;
            $purchasePricePerM2 = (float) $request->purchase_price_per_m2;

            $m2PerPiece = ($height * $width) / 10000;
            $m2PerBox = $m2PerPiece * $piecesPerBox;
            $totalM2 = $m2PerBox * $boxesQuantity;

            // Calculate pieces per m²
            $piecesPerM2 = $m2PerPiece > 0 ? (1 / $m2PerPiece) : 0;
            $piecesPerM2 = $m2PerPiece > 0 ? (1 / $m2PerPiece) : 0;

            // Logic validation
            if ($totalM2 <= 0) {
                if ($request->wantsJson()) {
                    return response()->json(['status' => 'error', 'errors' => ['total_m2' => ['Total m² cannot be zero.']]], 422);
                }

                return redirect()->back()->withErrors(['total_m2' => 'Total m² cannot be zero.']);
            }

            $totalPrice = $totalM2 * $pricePerM2;
            $totalPurchasePrice = $totalM2 * $purchasePricePerM2;

            // Set total stock qty for by_size
            $totalStockQty = $boxesQuantity;

            $salePricePerPiece = $salePricePerBox; // as salePricePerBox is piece price input
            $salePricePerBox = $salePricePerPiece * $piecesPerBox;
            $purchasePricePerPiece = $purchasePricePerPiece;
            $purchasePricePerBox = $purchasePricePerPiece * $piecesPerBox;

            $totalPrice = $totalStockQty * $salePricePerBox;
            $totalPurchasePrice = $totalStockQty * $purchasePricePerPiece;

        } elseif (in_array($mode, ['by_cartons', 'by_bandal'])) {
            // By Cartons Mode
            $piecesPerBox = (int) $request->pieces_per_box;
            if ($piecesPerBox <= 0) $piecesPerBox = 1;

            $boxesQuantityRaw = (string) $request->boxes_quantity;
            $loosePieces = (int) $request->loose_pieces;

            if (strpos($boxesQuantityRaw, '.') !== false) {
                $parts = explode('.', $boxesQuantityRaw);
                $boxesQuantity = (int)($parts[0] ?? 0);
                $looseFromDec = (int)($parts[1] ?? 0);
                $totalStockQty = ($piecesPerBox * $boxesQuantity) + $looseFromDec + $loosePieces;
            } else {
                $boxesQuantity = (int) $request->boxes_quantity;
                $totalStockQty = ($piecesPerBox * $boxesQuantity) + $loosePieces;
            }

            $inputSalePc = (float) $request->sale_price_per_box;
            $inputPurchPc = (float) $request->purchase_price_per_piece;

            $salePricePerPiece = $inputSalePc;
            $salePricePerBox = round($inputSalePc * $piecesPerBox, 2);

            $purchasePricePerPiece = $inputPurchPc;
            $purchasePricePerBox = round($inputPurchPc * $piecesPerBox, 2);

            $totalPrice = $totalStockQty * $salePricePerPiece;
            $totalPurchasePrice = $totalStockQty * $purchasePricePerPiece;

        } else {
            // Treat by_pieces, by_kg, by_meter, by_gm, by_feet, by_ton as piece-based mode
            $pieceQuantity = (int) $request->piece_quantity;
            $piecesPerBox = 1;

            // Pricing
            $salePricePerBox = (float) $request->sale_price_per_box;
            $purchasePricePerPiece = (float) $request->purchase_price_per_piece;

            $totalStockQty = $pieceQuantity;

            $salePricePerPiece = $salePricePerBox;
            $salePricePerBox = $salePricePerPiece;
            $purchasePricePerPiece = $purchasePricePerPiece;
            $purchasePricePerBox = $purchasePricePerPiece;

            $totalPrice = $totalStockQty * $salePricePerBox;
            $totalPurchasePrice = $totalStockQty * $purchasePricePerPiece;
        }

        // image handle
        $imagePath = Product::where('id', $id)->value('image');
        if ($request->hasFile('image')) {
            $imageName = time().'.'.$request->image->extension();
            $request->image->move(public_path('uploads/products'), $imageName);
            $imagePath = $imageName;
        }

        DB::transaction(function () use ($request, $id, $userId, $imagePath, $mode, $height, $width, $piecesPerBox,
            $boxesQuantity, $loosePieces, $pieceQuantity, $totalStockQty,
            $totalM2, $pricePerM2, $purchasePricePerM2, $salePricePerBox, $purchasePricePerPiece, $piecesPerM2,
            $salePricePerPiece, $purchasePricePerBox) {

            $variants = [];
            $saleDiscountPercent = (float) ($request->sale_discount_percent ?? 0);
            $purchaseDiscountPercent = (float) ($request->purchase_discount_percent ?? 0);
            if ($request->has('variant_name')) {
                $names = $request->variant_name;
                $sizes = $request->variant_size;
                $colors = $request->variant_color;
                $stocks = $request->variant_stock;
                $sale_prices = $request->variant_sale_price;
                $wholesale_prices = $request->variant_wholesale_price;
                $weight_factors = $request->variant_weight_per_piece;
                $purch_prices = $request->variant_purchase_price;
                $sale_discounts = $request->variant_sale_discount;
                $purch_discounts = $request->variant_purchase_discount;
                $alerts = $request->variant_alert_qty;
                $barcodes = $request->variant_barcode;
                $conv_factors = $request->variant_conv_factor;
                $is_bases = $request->variant_is_base;
                $units = $request->variant_unit;

                // Validate Conv Factors if Weight Unit is selected
                if (in_array($mode, ['by_kg', 'by_gm', 'by_ton'])) {
                    $factors = [];
                    $baseCount = 0;
                    for ($i = 0; $i < count($names); $i++) {
                        if (!empty($names[$i])) {
                            $factor = (float)($conv_factors[$i] ?? 0);
                            $isBase = (int)($is_bases[$i] ?? 0);
                            if ($factor <= 0) {
                                throw new \Exception("Conversion Factor must be greater than 0.");
                            }
                            if ($isBase === 1) {
                                $baseCount++;
                                if ($factor != 1) {
                                    throw new \Exception("Base variant must have Conversion Factor exactly equal to 1.");
                                }
                                // do not add base factor to $factors array
                            } else {
                                // Non‑base variant: ensure uniqueness
                                if (in_array((string)$factor, $factors, true)) {
                                    throw new \Exception("Duplicate Conversion Factor found: " . $factor);
                                }
                                $factors[] = (string)$factor;
                            }
                        }
                    }
                    if ($baseCount !== 1) {
                        throw new \Exception("Exactly one Base Variant is required for weight units.");
                    }
                }

                $baseConvForCarton = null;
                for ($i = 0; $i < count($names); $i++) {
                    if (!empty($names[$i])) {
                        $vConvFactor = (float)($conv_factors[$i] ?? 0);
                        $isBase = (int)($is_bases[$i] ?? 0);
                        if ($vConvFactor <= 0) $vConvFactor = 1;
                        if (in_array($mode, ['by_cartons', 'by_bandal']) && ($isBase === 1 || $baseConvForCarton === null)) {
                            $baseConvForCarton = $vConvFactor;
                        }

                        $vSalePrice = (float)($sale_prices[$i] ?? 0);
                        $vPurchPrice = (float)($purch_prices[$i] ?? 0);
                        $vWholesalePrice = (float)($wholesale_prices[$i] ?? 0);

                        // Price entered by user on product page is per 1 PCS. Carton price is multiplied by conversion factor.
                        $vSizeStr = trim((string)($sizes[$i] ?? '-'));
                        if (!in_array($mode, ['by_kg', 'by_gm', 'by_ton'])) {
                            $vWeightPerPiece = $this->parseSizeWeightInGrams($vSizeStr);
                        } else {
                            $vWeightPerPiece = (float)($weight_factors[$i] ?? 0);
                        }

                        $variants[] = [
                            'name' => $names[$i],
                            'size' => $vSizeStr !== '' ? $vSizeStr : '-',
                            'color' => $colors[$i] ?? '-',
                            'stock' => $stocks[$i] ?? 0,
                            'sale_price' => $vSalePrice,
                            'wholesale_price' => $vWholesalePrice,
                            'weight_per_piece' => $vWeightPerPiece,
                            'purch_price' => $vPurchPrice,
                            'sale_discount_percent' => (float)($sale_discounts[$i] ?? 0),
                            'purchase_discount_percent' => (float)($purch_discounts[$i] ?? 0),
                            'alert' => $alerts[$i] ?? 0,
                            'barcode' => $barcodes[$i] ?? $request->hs_code ?? '',
                            'hs_code' => $barcodes[$i] ?? $request->hs_code ?? '',
                            'conv_factor' => $vConvFactor,
                            'is_base_variant' => $is_bases[$i] ?? 0,
                            'unit' => $units[$i] ?? 'Pcs',
                        ];
                    }
                }
                if (in_array($mode, ['by_cartons', 'by_bandal']) && $baseConvForCarton) {
                    $piecesPerBox = (int)$baseConvForCarton;
                    $baseVariant = collect($variants)->firstWhere('is_base_variant', 1) ?? $variants[0];
                    if ($baseVariant) {
                        $salePricePerPiece = (float)($baseVariant['sale_price'] ?? 0);
                        $purchasePricePerPiece = (float)($baseVariant['purch_price'] ?? 0);
                        $purchasePricePerBox = round($purchasePricePerPiece * $piecesPerBox, 2);
                        $salePricePerBox = round($salePricePerPiece * $piecesPerBox, 2);
                    }
                }

                // Promote base-variant discounts to product-level so sale/purchase pages can fetch them
                $saleDiscountPercent = (float)($request->sale_discount_percent ?? 0);
                $purchaseDiscountPercent = (float)($request->purchase_discount_percent ?? 0);
                if (count($variants) > 0) {
                    $baseVariant = collect($variants)->firstWhere('is_base_variant', 1) ?? $variants[0];
                    if ($baseVariant) {
                        $saleDiscountPercent = (float)($baseVariant['sale_discount_percent'] ?? 0);
                        $purchaseDiscountPercent = (float)($baseVariant['purchase_discount_percent'] ?? 0);
                    }
                }
            }

            // color update logic
            $final_color = null;
            if (count($variants) > 0) {
                $final_color = json_encode($variants);
            } else if ($request->has('color')) {
                $final_color = json_encode($request->color);
            } else {
                // keep old color if not submitted
                $final_color = Product::where('id', $id)->value('color');
            }

            $existingProd = Product::find($id);
            $newTrackingType = $request->input('tracking_type', $existingProd->tracking_type ?? 'simple');
            if (! in_array($newTrackingType, ['simple', 'batch', 'serial'], true)) {
                $newTrackingType = 'simple';
            }

            $resolvedWeightPerPiece = (float)($request->weight_per_piece ?? 0);
            if (!in_array($mode, ['by_kg', 'by_gm', 'by_ton']) && count($variants) > 0) {
                $baseVarWeight = collect($variants)->firstWhere('is_base_variant', 1)['weight_per_piece'] ?? ($variants[0]['weight_per_piece'] ?? 0);
                $resolvedWeightPerPiece = (float)$baseVarWeight;
            } elseif ($resolvedWeightPerPiece <= 0 && count($variants) > 0) {
                $baseVarWeight = collect($variants)->firstWhere('is_base_variant', 1)['weight_per_piece'] ?? ($variants[0]['weight_per_piece'] ?? 0);
                $resolvedWeightPerPiece = (float)$baseVarWeight;
            }

            Product::where('id', $id)->update([
                'creater_id' => $userId,
                'category_id' => $request->category_id,
                'sub_category_id' => $request->sub_category_id,
                'item_code' => $request->item_code ?? ($existingProd->item_code ?? null),
                'item_name' => $request->product_name,
                'tracking_type' => $newTrackingType,
                'barcode_path' => $request->hs_code ?? $request->barcode_path ?? rand(100000000000, 999999999999),
                'unit_id' => $request->unit,
                'brand_id' => $request->brand_id,
                'model' => is_array($request->model) ? json_encode(array_values(array_filter($request->model))) : $request->model,
                'image' => $imagePath,
                'color' => $final_color,
                'purchase_discount_percent' => $purchaseDiscountPercent,
                'sale_discount_percent' => $saleDiscountPercent,
                'alert_quantity' => $request->alert_quantity,
                'alert_carton_quantity' => $request->alert_carton_quantity,

                // New Fields
                'size_mode' => $mode,
                'height' => $height,
                'width' => $width,
                'pieces_per_box' => $piecesPerBox,
                'pieces_per_m2' => $piecesPerM2,
                // 'boxes_quantity' => $boxesQuantity,
                // 'loose_pieces' => $loosePieces,
                // 'piece_quantity' => $pieceQuantity,
                // 'total_stock_qty' => $totalStockQty,

                'total_m2' => $totalM2,

                // Prices
                'price_per_m2' => $pricePerM2,
                'purchase_price_per_m2' => $purchasePricePerM2,

                'sale_price_per_box' => $salePricePerBox,
                'sale_price_per_piece' => $salePricePerPiece,
                'wholesale_price' => $request->wholesale_price ?? 0,
                'weight_per_piece' => $resolvedWeightPerPiece,
                'purchase_price_per_piece' => $purchasePricePerPiece,
                'purchase_price_per_box' => $purchasePricePerBox,
                'hs_code' => $request->hs_code,
                'retail_price' => $request->filled('retail_price') ? (float)$request->retail_price : $salePricePerPiece,
                'trade_price' => $request->filled('trade_price') ? (float)$request->trade_price : $purchasePricePerPiece,
                'tax_type_id' => $request->tax_type_id ?: null,
                'is_third_schedule' => ($request->tax_type_id && ($tt = \App\Models\TaxType::find($request->tax_type_id)) && $tt->isThirdSchedule()) ? 1 : ($request->has('is_third_schedule') && in_array($request->is_third_schedule, ['1', 1, true, 'on']) ? 1 : 0),

                // 'total_price' => $totalPrice, // Removed: Not in DB
                // 'total_purchase_price' => $totalPurchasePrice, // Removed: Not in DB

                'is_part' => 0,
                'is_assembled' => 0,
                'is_web_visible' => $request->has('is_web_visible') ? 1 : 0,
                'show_on_homepage' => $request->has('show_on_homepage') ? 1 : 0,
                'auto_hide_out_of_stock' => $request->has('auto_hide_out_of_stock') ? 1 : 0,
                'promo_tag' => $request->promo_tag,
                'web_sale_price' => $request->web_sale_price,
                'meta_title' => $request->meta_title,
                'meta_description' => $request->meta_description,
                'updated_at' => now(),
            ]);

            // Sync Batch / Expiry records when tracking_type is 'batch'
            if ($newTrackingType === 'batch' && $request->has('batch_no')) {
                $targetWh = \App\Models\Warehouse::orderBy('id')->first();
                $whId = $targetWh ? $targetWh->id : 1;

                $batchIds = $request->input('batch_id', []);
                $batchNos = $request->input('batch_no', []);
                $batchMfgs = $request->input('batch_mfg_date', []);
                $batchExps = $request->input('batch_expiry_date', []);
                $batchQtys = $request->input('batch_qty', []);

                foreach ($batchNos as $idx => $bNo) {
                    $bNo = trim((string) $bNo);
                    if ($bNo === '') {
                        continue;
                    }
                    $bId = !empty($batchIds[$idx]) ? (int) $batchIds[$idx] : null;
                    $bMfg = !empty($batchMfgs[$idx]) ? $batchMfgs[$idx] : null;
                    $bExp = !empty($batchExps[$idx]) ? $batchExps[$idx] : null;
                    $bQty = isset($batchQtys[$idx]) && $batchQtys[$idx] !== '' ? (float) $batchQtys[$idx] : 0;

                    if ($bId) {
                        \App\Models\ProductBatch::where('id', $bId)
                            ->where('product_id', $id)
                            ->update([
                                'batch_no' => $bNo,
                                'mfg_date' => $bMfg,
                                'expiry_date' => $bExp,
                                'qty' => $bQty,
                            ]);
                    } else {
                        \App\Models\ProductBatch::create([
                            'product_id' => $id,
                            'warehouse_id' => $whId,
                            'batch_no' => $bNo,
                            'mfg_date' => $bMfg,
                            'expiry_date' => $bExp,
                            'qty' => $bQty,
                            'cost_price' => $purchasePricePerPiece,
                            'remarks' => 'Added via Product Edit',
                        ]);
                    }
                }
            }

            // Sync newly added Serials / IMEIs when tracking_type is 'serial'
            if ($newTrackingType === 'serial' && !empty($request->initial_serials)) {
                $targetWh = \App\Models\Warehouse::orderBy('id')->first();
                $whId = $targetWh ? $targetWh->id : 1;
                $serialsRaw = is_array($request->initial_serials)
                    ? $request->initial_serials
                    : preg_split('/[\r\n,]+/', (string) $request->initial_serials);
                foreach ($serialsRaw as $sNum) {
                    $sNum = trim((string) $sNum);
                    if ($sNum !== '') {
                        \App\Models\ProductSerial::firstOrCreate([
                            'product_id' => $id,
                            'serial_number' => $sNum,
                        ], [
                            'warehouse_id' => $whId,
                            'status' => 'available',
                            'cost_price' => $purchasePricePerPiece,
                            'remarks' => 'Added via Product Edit',
                        ]);
                    }
                }
            }

            // BOM re-save logic removed as table does not exist
            // DB::table('product_boms')->where('product_id', $id)->delete();

            // Upload Website Gallery Images
            if ($request->hasFile('web_images')) {
                // Remove old images if new ones are uploaded
                $oldImages = \App\Models\ProductWebImage::where('product_id', $id)->get();
                foreach($oldImages as $oldImg) {
                    if(file_exists(public_path('uploads/products/'.$oldImg->image_path))) {
                        unlink(public_path('uploads/products/'.$oldImg->image_path));
                    }
                    $oldImg->delete();
                }

                foreach ($request->file('web_images') as $index => $file) {
                    $fileName = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                    $file->move(public_path('uploads/products'), $fileName);
                    \App\Models\ProductWebImage::create([
                        'product_id' => $id,
                        'image_path' => $fileName,
                        'sort_order' => $index
                    ]);
                }
            }

            // ✅ Update WarehouseStock box quantity based on new pieces_per_box (preserve total_pieces)
            $warehouseStock = \App\Models\WarehouseStock::where('product_id', $id)->first();
            
            $ppb = $piecesPerBox > 0 ? $piecesPerBox : 1;

            if ($warehouseStock) {
                $hasInit = \App\Models\StockMovement::where('product_id', $id)->where('ref_type', 'INIT')->exists();
                $initQty = (float) \App\Models\StockMovement::where('product_id', $id)->where('ref_type', 'INIT')->sum('qty');
                
                $oldInitial = $hasInit ? $initQty : 0;
                $delta = $totalStockQty - $oldInitial;

                if ($delta != 0) {
                    $warehouseStock->total_pieces += $delta;
                    
                    \App\Models\StockMovement::create([
                        'product_id' => $id,
                        'type' => 'adjustment',
                        'qty' => $delta,
                        'ref_type' => 'INIT',
                        'note' => 'Initial stock corrected (' . $oldInitial . ' -> ' . $totalStockQty . ')',
                    ]);
                }

                $warehouseStock->quantity = round($warehouseStock->total_pieces / $ppb, 2);
                $warehouseStock->save();
            } elseif ($totalStockQty > 0) {
                $targetWh = \App\Models\Warehouse::orderBy('id')->first();
                \App\Models\WarehouseStock::create([
                    'warehouse_id' => $targetWh ? $targetWh->id : 1,
                    'product_id' => $id,
                    'total_pieces' => $totalStockQty,
                    'quantity' => round($totalStockQty / $ppb, 2),
                    'remarks' => 'Initial Stock Added on Edit',
                ]);
                \App\Models\StockMovement::create([
                    'product_id' => $id,
                    'type' => 'adjustment',
                    'qty' => $totalStockQty,
                    'ref_type' => 'INIT',
                    'note' => 'Initial stock added on edit',
                ]);
            }

            // Manual stock adjustment (extra on top)
            if ($request->filled('stock_adjust') && (float) $request->stock_adjust != 0) {
                $adjQty = (float) $request->stock_adjust;

                StockMovement::create([
                    'product_id' => $id,
                    'type'       => 'adjustment',
                    'qty'        => $adjQty,
                    'ref_type'   => 'ADJ',
                    'note'       => 'Manual stock adjustment',
                ]);

                $this->upsertStocks($id, $adjQty, 1, 1);
            }
        });

        $this->forgetProductSearchCache();

        if ($request->wantsJson()) {
            return response()->json(['status' => 'success', 'message' => 'Product updated successfully']);
        }

        return redirect()->back()->with('success', 'Product updated successfully');
    }

    public function bulkUpdate(Request $request)
    {
        $userId = auth()->id();
        $productsData = $request->input('products', []);

        if (empty($productsData)) {
            return response()->json(['status' => 'error', 'message' => 'No products selected for update.'], 400);
        }

        try {
            DB::transaction(function () use ($productsData, $userId) {
                foreach ($productsData as $id => $data) {
                    $product = Product::findOrFail($id);
                    $updateData = [
                        'creater_id' => $userId,
                        'updated_at' => now(),
                    ];

                    // 1. Category
                    if (array_key_exists('category_id', $data)) {
                        $updateData['category_id'] = $data['category_id'];
                    }

                    // 2. Alert quantity (Min Qty in Cartons)
                    if (array_key_exists('alert_carton_quantity', $data)) {
                        $val = $data['alert_carton_quantity'];
                        $updateData['alert_carton_quantity'] = ($val !== null && $val !== '') ? (int)$val : null;
                        
                        // Sync alert_quantity (pieces) for legacy compatibility
                        $ppb = $product->pieces_per_box > 0 ? $product->pieces_per_box : 1;
                        $updateData['alert_quantity'] = ($val !== null && $val !== '') ? ((int)$val * $ppb) : null;
                    }

                    // 3. Discounts
                    if (array_key_exists('purchase_discount_percent', $data)) {
                        $updateData['purchase_discount_percent'] = (float)$data['purchase_discount_percent'];
                    }
                    if (array_key_exists('sale_discount_percent', $data)) {
                        $updateData['sale_discount_percent'] = (float)$data['sale_discount_percent'];
                    }

                    // 4. Prices
                    $tradePrice = null;
                    $retailPrice = null;

                    if (array_key_exists('purchase_price_per_piece', $data)) {
                        $tradePrice = (float)$data['purchase_price_per_piece'];
                    }
                    if (array_key_exists('sale_price_per_piece', $data)) {
                        $retailPrice = (float)$data['sale_price_per_piece'];
                    }

                    if ($product->size_mode === 'by_size') {
                        $m2PerPiece = ($product->height * $product->width) / 10000;
                        $m2PerBox = $m2PerPiece * ($product->pieces_per_box ?: 1);

                        if ($tradePrice !== null) {
                            $updateData['purchase_price_per_piece'] = $tradePrice;
                            $purchasePricePerM2 = $m2PerPiece > 0 ? ($tradePrice / $m2PerPiece) : 0;
                            $updateData['purchase_price_per_m2'] = $purchasePricePerM2;
                            $updateData['purchase_price_per_box'] = $m2PerBox * $purchasePricePerM2;
                        }

                        if ($retailPrice !== null) {
                            $updateData['sale_price_per_piece'] = $retailPrice;
                            $pricePerM2 = $m2PerPiece > 0 ? ($retailPrice / $m2PerPiece) : 0;
                            $updateData['price_per_m2'] = $pricePerM2;
                            $updateData['sale_price_per_box'] = $m2PerBox * $pricePerM2;
                        }
                    } elseif (in_array($product->size_mode, ['by_cartons', 'by_bandal'])) {
                        $ppb = $product->pieces_per_box > 0 ? $product->pieces_per_box : 1;

                        if ($tradePrice !== null) {
                            $updateData['purchase_price_per_piece'] = $tradePrice;
                            $updateData['purchase_price_per_box'] = $tradePrice * $ppb;
                        }

                        if ($retailPrice !== null) {
                            $updateData['sale_price_per_piece'] = $retailPrice;
                            $updateData['sale_price_per_box'] = $retailPrice * $ppb;
                        }
                    } else { // by_pieces / fallback
                        if ($tradePrice !== null) {
                            $updateData['purchase_price_per_piece'] = $tradePrice;
                            $updateData['purchase_price_per_box'] = $tradePrice;
                        }

                        if ($retailPrice !== null) {
                            $updateData['sale_price_per_piece'] = $retailPrice;
                            $updateData['sale_price_per_box'] = $retailPrice;
                        }
                    }

                    $product->update($updateData);
                }
            });

            return response()->json(['status' => 'success', 'message' => 'Products bulk updated successfully.']);
        } catch (\Exception $e) {
            return response()->json(['status' => 'error', 'message' => 'Error: ' . $e->getMessage()], 500);
        }
    }

    // ===== Edit view =====
    public function edit($id)
    {
        $product = Product::with('category_relation', 'sub_category_relation', 'unit', 'brand', 'warehouseStocks')
            ->findOrFail($id);
        $categories = Category::all();
        $subcategories = SubCategory::all();
        $brands = Brand::all();
        $taxTypes = \App\Models\TaxType::active()->orderBy('code')->get();

        // Calculate current stock from WarehouseStock (the real source of truth)
        $totalPieces = $product->warehouseStocks->sum('total_pieces');
        $ppb = $product->pieces_per_box > 0 ? $product->pieces_per_box : 1;

        // For editing initial stock, we want to show the original initial stock, not the current remaining stock
        $initQty = \App\Models\StockMovement::where('product_id', $product->id)->where('ref_type', 'INIT')->sum('qty');
        // If there's an INIT record, use it. Otherwise fallback to current stock.
        $hasInit = \App\Models\StockMovement::where('product_id', $product->id)->where('ref_type', 'INIT')->exists();
        $displayPieces = $hasInit ? $initQty : $totalPieces;

        if (in_array($product->size_mode, ['by_cartons', 'by_bandal']) || $product->size_mode === 'by_size') {
            $product->boxes_quantity = (int) floor($displayPieces / $ppb);
            $product->loose_pieces   = (int) ($displayPieces % $ppb);
        } elseif ($product->size_mode === 'by_pieces') {
            $product->piece_quantity  = (int) $displayPieces;
            $product->boxes_quantity  = 0;
            $product->loose_pieces    = 0;
        }

        // Robustly parse variants from $product->color
        $variants = [];
        if (!empty($product->color)) {
            $raw = $product->color;
            if (is_string($raw)) {
                // Check if base64 encoded
                $b64 = base64_decode($raw, true);
                if ($b64 !== false && (str_starts_with(trim($b64), '[') || str_starts_with(trim($b64), '{'))) {
                    $raw = $b64;
                }
                $decoded = json_decode($raw, true);
                // Handle double json encoded strings
                if (is_string($decoded)) {
                    $decoded2 = json_decode($decoded, true);
                    if (is_array($decoded2)) {
                        $decoded = $decoded2;
                    }
                }
            } else {
                $decoded = $raw;
            }

            if (is_array($decoded)) {
                if (isset($decoded['name'])) {
                    $variants = [$decoded];
                } elseif (isset($decoded[0])) {
                    if (is_array($decoded[0])) {
                        $variants = array_values($decoded);
                    } elseif (is_string($decoded[0])) {
                        foreach ($decoded as $idx => $cName) {
                            $variants[] = [
                                'name' => $product->item_name . ($cName ? ' - ' . $cName : ''),
                                'size' => '',
                                'color' => $cName,
                                'unit' => optional($product->unit)->name ?? (in_array($product->size_mode, ['by_cartons', 'by_bandal']) ? 'Carton' : 'Pcs'),
                                'stock' => $idx === 0 ? ((in_array($product->size_mode, ['by_cartons', 'by_bandal'])) ? (($product->boxes_quantity ?: 0) . ($product->loose_pieces ? '.' . $product->loose_pieces : '')) : ($totalPieces ?: 0)) : 0,
                                'sale_price' => $product->sale_price_per_piece ?? $product->sale_price_per_box ?? 0,
                                'wholesale_price' => $product->wholesale_price ?? 0,
                                'purch_price' => $product->purchase_price_per_piece ?? 0,
                                'alert' => $product->alert_quantity ?? (($product->alert_carton_quantity ?? 0) * ($product->pieces_per_box > 0 ? $product->pieces_per_box : 1)),
                                'barcode' => '',
                                'conv_factor' => (in_array($product->size_mode, ['by_cartons', 'by_bandal'])) ? ($product->pieces_per_box ?: 1) : 1,
                                'is_base_variant' => $idx === 0 ? 1 : 0
                            ];
                        }
                    }
                } else {
                    $variants = array_values($decoded);
                }
            } elseif (is_string($raw) && trim($raw) !== '' && trim($raw) !== 'null') {
                $variants[] = [
                    'name' => $product->item_name . ' - ' . $raw,
                    'size' => '',
                    'color' => $raw,
                    'unit' => optional($product->unit)->name ?? (in_array($product->size_mode, ['by_cartons', 'by_bandal']) ? 'Carton' : 'Pcs'),
                    'stock' => (in_array($product->size_mode, ['by_cartons', 'by_bandal'])) ? (($product->boxes_quantity ?: 0) . ($product->loose_pieces ? '.' . $product->loose_pieces : '')) : ($totalPieces ?: 0),
                    'sale_price' => $product->sale_price_per_piece ?: $product->sale_price_per_box ?: 0,
                    'wholesale_price' => $product->wholesale_price ?? 0,
                    'purch_price' => $product->purchase_price_per_piece ?? 0,
                    'alert' => $product->alert_quantity ?? (($product->alert_carton_quantity ?? 0) * ($product->pieces_per_box > 0 ? $product->pieces_per_box : 1)),
                    'barcode' => $product->barcode_path ?? '',
                    'conv_factor' => (in_array($product->size_mode, ['by_cartons', 'by_bandal'])) ? ($product->pieces_per_box ?: 1) : 1,
                    'is_base_variant' => 1
                ];
            }
        }

        if (empty($variants)) {
            $variants = [
                [
                    'name' => $product->item_name,
                    'size' => '-',
                    'color' => '-',
                    'unit' => optional($product->unit)->name ?? (in_array($product->size_mode, ['by_cartons', 'by_bandal']) ? 'Carton' : 'Pcs'),
                    'stock' => (in_array($product->size_mode, ['by_cartons', 'by_bandal'])) ? (($product->boxes_quantity ?: 0) . ($product->loose_pieces ? '.' . $product->loose_pieces : '')) : ($totalPieces ?: 0),
                    'sale_price' => $product->sale_price_per_piece ?: $product->sale_price_per_box ?: 0,
                    'wholesale_price' => $product->wholesale_price ?: 0,
                    'purch_price' => $product->purchase_price_per_piece ?: 0,
                    'alert' => $product->alert_quantity ?: (($product->alert_carton_quantity ?? 0) * ($product->pieces_per_box > 0 ? $product->pieces_per_box : 1)),
                    'barcode' => $product->barcode_path ?: '',
                    'conv_factor' => (in_array($product->size_mode, ['by_cartons', 'by_bandal'])) ? ($product->pieces_per_box ?: 1) : 1,
                    'is_base_variant' => 1,
                ]
            ];
        }

        if (!empty($variants)) {
            $hasBase = false;
            foreach ($variants as $v) {
                if (!empty($v['is_base_variant'])) {
                    $hasBase = true;
                    break;
                }
            }
            if (!$hasBase && isset($variants[0])) {
                $variants[0]['is_base_variant'] = 1;
            }
        }

        // Variants prices are stored and edited as per-piece (1 PCS) prices. Carton prices are computed live on page.

        $batches = \App\Models\ProductBatch::where('product_id', $product->id)->orderBy('id')->get();
        $serials = \App\Models\ProductSerial::where('product_id', $product->id)->orderBy('id')->get();

        return view('admin_panel.product.edit', compact('product', 'categories', 'subcategories', 'brands', 'variants', 'taxTypes', 'batches', 'serials'));
    }

    // ===== Barcode view =====
    public function barcode($id)
    {
        $product = Product::findOrFail($id);

        return view('admin_panel.product.barcode', compact('product'));
    }

    // Shared validation rules
    private function validateProductRequest(Request $request)
    {
        $rules = [
            'product_name' => 'required|string|max:255',
            'category_id' => 'required',
            'sub_category_id' => 'nullable',
            'brand_id' => 'required',
            'unit' => 'nullable',
            'model' => 'nullable', // Made nullable
            'size_mode' => 'required|in:by_size,by_cartons,by_bandal,by_pieces,by_kg,by_meter,by_gm,by_feet,by_ton',
            'purchase_discount_percent' => 'nullable|numeric|min:0|max:100',
            'sale_discount_percent' => 'nullable|numeric|min:0|max:100',
            'alert_quantity' => 'nullable|integer|min:0',
            'alert_carton_quantity' => 'nullable|integer|min:0',
        ];

        // Conditional rules logic
        $mode = $request->size_mode;

        if ($mode === 'by_size') {
            $rules = array_merge($rules, [
                'height' => 'required|numeric|gt:0',
                'width' => 'required|numeric|gt:0',
                'pieces_per_box' => 'required|integer|gt:0',
                'boxes_quantity' => 'required|integer|min:0', // Allowed 0 stock
                'price_per_m2' => 'required|numeric|min:0', // Allowed 0 price
                'purchase_price_per_m2' => 'required|numeric|min:0',
            ]);
        } elseif (in_array($mode, ['by_cartons', 'by_bandal'])) {
            $rules = array_merge($rules, [
                'pieces_per_box' => 'nullable|integer|min:1',
                'boxes_quantity' => 'nullable|numeric|min:0',
                'loose_pieces' => 'nullable|integer|min:0',
                'sale_price_per_box' => 'nullable|numeric|min:0',
                'purchase_price_per_piece' => 'nullable|numeric|min:0',
            ]);
        } else {
            $rules = array_merge($rules, [
                'piece_quantity' => 'nullable|numeric|min:0', // Allowed 0 stock
                'sale_price_per_box' => 'nullable|numeric|min:0',
                'purchase_price_per_piece' => 'nullable|numeric|min:0',
            ]);
        }

        return \Illuminate\Support\Facades\Validator::make($request->all(), $rules);
    }

    // AJAX Validation Endpoint
    public function validateForm(Request $request)
    {
        $validator = $this->validateProductRequest($request);

        if ($validator->fails()) {
            return response()->json(['status' => 'error', 'errors' => $validator->errors()], 422);
        }

        return response()->json(['status' => 'success', 'message' => 'Valid']);
    }

    // ===== Toggle Product Active/Inactive =====
    public function toggleActive($id)
    {
        $product = Product::findOrFail($id);
        $product->is_active = !$product->is_active;
        $product->save();

        return response()->json([
            'success'   => true,
            'is_active' => $product->is_active,
            'message'   => $product->is_active ? 'Product activated successfully.' : 'Product deactivated successfully.',
        ]);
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
     * AJAX endpoint to get full tracking details of a product
     */
    public function getTrackingInfo(Request $request, $id)
    {
        if (strpos((string)$id, '|variant|') !== false) {
            $parts = explode('|variant|', (string)$id);
            $id = (int) $parts[0];
        }

        $product = Product::findOrFail($id);
        $warehouseId = $request->get('warehouse_id');

        $trackingType = $product->tracking_type ?? 'simple';

        // Available batches with stock > 0
        $batchQuery = \App\Models\ProductBatch::where('product_id', $product->id)->where('qty', '>', 0);
        if ($warehouseId) {
            $batchQuery->where('warehouse_id', $warehouseId);
        }
        $batches = $batchQuery->orderBy('expiry_date', 'asc')->get();

        // All batches ever created for this product (for purchase restocking)
        $allBatches = \App\Models\ProductBatch::where('product_id', $product->id)
            ->orderBy('id', 'desc')
            ->get(['id', 'batch_no', 'mfg_date', 'expiry_date', 'qty']);

        // Available serials (status = available)
        $serialQuery = \App\Models\ProductSerial::where('product_id', $product->id)->where('status', 'available');
        if ($warehouseId) {
            $serialQuery->where('warehouse_id', $warehouseId);
        }
        $serials = $serialQuery->orderBy('serial_number', 'asc')->get(['id', 'serial_number', 'batch_id', 'status']);

        // Check if product has any transactions
        $hasTransactions = \App\Models\StockMovement::where('product_id', $product->id)->exists()
            || \App\Models\SaleItem::where('product_id', $product->id)->exists()
            || \App\Models\PurchaseItem::where('product_id', $product->id)->exists();

        return response()->json([
            'success' => true,
            'product_id' => $product->id,
            'product_name' => $product->item_name,
            'tracking_type' => $trackingType,
            'is_batch' => $trackingType === 'batch',
            'is_serial' => $trackingType === 'serial',
            'is_simple' => $trackingType === 'simple',
            'has_transactions' => $hasTransactions,
            'batches' => $batches,
            'all_batches' => $allBatches,
            'serials' => $serials,
        ]);
    }

    /**
     * Set / Lock product tracking nature (simple, batch, serial)
     */
    public function setTrackingType(Request $request, $id)
    {
        if (strpos((string)$id, '|variant|') !== false) {
            $parts = explode('|variant|', (string)$id);
            $id = (int) $parts[0];
        }

        $request->validate([
            'tracking_type' => 'required|in:simple,batch,serial',
        ]);

        $product = Product::findOrFail($id);
        $product->tracking_type = $request->tracking_type;
        $product->save();

        return response()->json([
            'success' => true,
            'message' => "Product tracking set to '{$request->tracking_type}'.",
            'tracking_type' => $product->tracking_type,
        ]);
    }

}
