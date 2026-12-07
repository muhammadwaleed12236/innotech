<?php

namespace Database\Seeders;

use App\Http\Controllers\CustomerController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\SaleReturnController;
use App\Http\Controllers\VendorController;
use App\Http\Controllers\VoucherController;
use App\Models\Account;
use App\Models\AccountHead;
use App\Models\Branch;
use App\Models\Brand;
use App\Models\Customer;
use App\Models\ExpenseCategory;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\SalesOfficer;
use App\Models\Unit;
use App\Models\User;
use App\Models\Vendor;
use App\Models\Warehouse;
use App\Models\Zone;
use Illuminate\Database\Seeder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class CompleteAuditSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::find(1);
        if (!$admin) {
            throw new \RuntimeException('User #1 (Super Admin) not found.');
        }
        Auth::login($admin);

        // Clean slate for test master & transactional tables (preserve base system tables)
        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        $tablesToClean = [
            'journal_entries', 'voucher_details', 'voucher_masters', 'expense_vouchers',
            'receipts_vouchers', 'payment_vouchers', 'customer_payments', 'vendor_payments',
            'customer_ledgers', 'vendor_ledgers', 'damaged_return_stocks',
            'sale_return_items', 'sale_returns', 'sale_items', 'sales',
            'purchase_return_items', 'purchase_returns', 'purchase_items', 'purchases',
            'stock_movements', 'warehouse_stocks', 'product_batches', 'product_serials',
            'customer_custom_field_values', 'products', 'customers', 'vendors',
            'sales_officers', 'zones', 'brands', 'units', 'expense_categories',
            'accounts', 'account_heads',
        ];
        foreach ($tablesToClean as $t) {
            if (\Illuminate\Support\Facades\Schema::hasTable($t)) {
                DB::table($t)->truncate();
            }
        }
        DB::table('invoice_series')->update(['next_number' => 1]);
        DB::statement('SET FOREIGN_KEY_CHECKS=1');

        // 1. Branch & Warehouses
        $branch = Branch::updateOrCreate(
            ['id' => 1],
            [
                'name' => 'Main Branch - Jamal & Brothers',
                'address' => 'Main Bazaar, Mardan',
                'number' => '0937-814795',
                'user_id' => $admin->id,
            ]
        );
        Warehouse::whereIn('id', [1, 2, 3])->update(['branch_id' => $branch->id]);

        // 2. Accounts & Heads (Cash + Bank with realistic opening capital)
        $this->call(AccountsAndHeadsSeeder::class);
        $cashAccount = Account::where('account_code', 'CASH')->first();
        $bankAccount = Account::where('account_code', 'UBL')->first();
        if ($cashAccount && (float) $cashAccount->opening_balance == 0.0) {
            $cashAccount->update(['opening_balance' => 100000, 'current_balance' => 100000, 'branch_id' => $branch->id]);
        }
        if ($bankAccount && (float) $bankAccount->opening_balance == 0.0) {
            $bankAccount->update(['opening_balance' => 500000, 'current_balance' => 500000, 'branch_id' => $branch->id]);
        }

        // Expense Categories
        $expCatFreight = ExpenseCategory::firstOrCreate(
            ['name' => 'Freight & Cartage'],
            ['branch_id' => $branch->id, 'code' => 'EXP-FRT', 'description' => 'Inbound & outbound delivery freight']
        );
        $expCatRent = ExpenseCategory::firstOrCreate(
            ['name' => 'Shop Rent'],
            ['branch_id' => $branch->id, 'code' => 'EXP-RNT', 'description' => 'Monthly warehouse & office rent']
        );

        // 3. Units, Brands, Zones, Sales Officers
        $unitCarton = Unit::firstOrCreate(['name' => 'Carton'], ['branch_id' => $branch->id]);
        $unitPcs = Unit::firstOrCreate(['name' => 'Piece'], ['branch_id' => $branch->id]);
        Unit::firstOrCreate(['name' => 'Kilogram'], ['branch_id' => $branch->id]);
        Unit::firstOrCreate(['name' => 'Gram'], ['branch_id' => $branch->id]);

        $brandBake = Brand::firstOrCreate(['name' => 'Bake Parlor'], ['branch_id' => $branch->id]);
        $brandNational = Brand::firstOrCreate(['name' => 'National Foods'], ['branch_id' => $branch->id]);

        Zone::firstOrCreate(['zone' => 'Mardan'], ['branch_id' => $branch->id]);
        Zone::firstOrCreate(['zone' => 'Nowshera'], ['branch_id' => $branch->id]);
        Zone::firstOrCreate(['zone' => 'Peshawar'], ['branch_id' => $branch->id]);

        $booker = SalesOfficer::firstOrCreate(
            ['mobile' => '0300-1112233'],
            [
                'branch_id' => $branch->id,
                'code' => 'OB-01',
                'name' => 'Tariq Mahmood',
                'type' => 'Order Booker',
                'commission_rate' => 1.5,
                'status' => 1,
            ]
        );
        $salesman = SalesOfficer::firstOrCreate(
            ['mobile' => '0300-4445566'],
            [
                'branch_id' => $branch->id,
                'code' => 'SM-01',
                'name' => 'Kamran Khan',
                'type' => 'Salesman',
                'commission_rate' => 1.0,
                'status' => 1,
            ]
        );

        // 4. Vendors (via VendorController)
        $vendorCtrl = app(VendorController::class);

        $vendorCtrl->store(new Request([
            'name' => 'Bake Parlor Foods Pvt Ltd',
            'party_type' => 'vendor',
            'phone' => '021-35001122',
            'ntn_number' => '0816613-7',
            'strn_number' => '02-01-2000-001-19',
            'province' => 'KPK',
            'city' => 'Mardan',
            'area' => 'Industrial Estate',
            'address' => 'Plot 14, Industrial Area',
            'opening_balance' => 0,
        ]));
        $vendor1 = Vendor::where('name', 'Bake Parlor Foods Pvt Ltd')->firstOrFail();

        $vendorCtrl->store(new Request([
            'name' => 'National Foods Distributor',
            'party_type' => 'vendor',
            'phone' => '091-5811223',
            'ntn_number' => '1234567-8',
            'strn_number' => '03-02-1000-002-11',
            'province' => 'KPK',
            'city' => 'Peshawar',
            'area' => 'Ring Road',
            'address' => 'Warehouse 7, Ring Road',
            'opening_balance' => 10000, // Opening payable test
        ]));
        $vendor2 = Vendor::where('name', 'National Foods Distributor')->firstOrFail();

        // 5. Customers (via CustomerController)
        $custCtrl = app(\App\Http\Controllers\CustomerController::class);

        // Customer 1: Registered Filer (STRN + NTN) with Opening Balance 5,000
        $custCtrl->store(new Request([
            'party_type' => 'customer',
            'customer_type' => 'Distributor',
            'customer_name' => 'Al-Madina Super Store (Filer)',
            'filer_type' => 'filer',
            'ntn_number' => '4455667-1',
            'strn_number' => '01-01-4455-001-22',
            'zone' => 'Mardan',
            'province' => 'KPK',
            'city' => 'Mardan',
            'area' => 'Bank Road',
            'mobile' => '0333-9001122',
            'sales_officer_id' => $booker->id,
            'opening_balance' => 5000,
        ]));
        $custFiler = Customer::where('customer_name', 'Al-Madina Super Store (Filer)')->firstOrFail();

        // Customer 2: Unregistered Non-Filer (No STRN, No NTN) -> gets 4% Further Tax + 2.5% Adv Tax
        $custCtrl->store(new Request([
            'party_type' => 'customer',
            'customer_type' => 'Retailer',
            'customer_name' => 'Khakasar Mart (Non-Filer)',
            'filer_type' => 'non_filer',
            'zone' => 'Nowshera',
            'province' => 'KPK',
            'city' => 'Nowshera',
            'area' => 'Nowshera Road',
            'mobile' => '0345-8887766',
            'sales_officer_id' => $booker->id,
            'opening_balance' => 0,
        ]));
        $custNonFiler = Customer::where('customer_name', 'Khakasar Mart (Non-Filer)')->firstOrFail();

        // Customer 3: Cash Counter (for POS Exchange test)
        $custCtrl->store(new Request([
            'party_type' => 'customer',
            'customer_type' => 'Walk-in',
            'customer_name' => 'Cash Counter (Jamal & Brothers)',
            'filer_type' => 'non_filer',
            'zone' => 'Mardan',
            'province' => 'KPK',
            'city' => 'Mardan',
            'area' => 'Main Bazaar',
            'mobile' => '0300-0000000',
            'opening_balance' => 0,
        ]));
        $custCash = Customer::where('customer_name', 'Cash Counter (Jamal & Brothers)')->firstOrFail();

        // 6. Products (via ProductController::store_product)
        // Domain Rule: No separate purchase price — trade_price IS base price, purchase discounts reduce cost.
        $prodCtrl = app(ProductController::class);
        $catId = DB::table('categories')->value('id') ?? 1;
        $subCatId = DB::table('subcategories')->where('category_id', $catId)->value('id');

        // Product 1: 3rd Schedule (0014 - 18% on MRP), 400gm x 10 pcs/ctn
        $p1Req = new Request([
            'product_name' => 'Colored Macaroni Elbow 400gm',
            'category_id' => $catId,
            'sub_category_id' => $subCatId,
            'brand_id' => $brandBake->id,
            'unit' => $unitCarton->id,
            'size_mode' => 'by_cartons',
            'pieces_per_box' => 10,
            'boxes_quantity' => 0,
            'loose_pieces' => 0,
            'sale_price_per_box' => 215, // per piece sale price
            'purchase_price_per_piece' => 0, // intentionally 0 per domain rule (trade_price is base)
            'trade_price' => 200,
            'retail_price' => 250,
            'tax_type_id' => 3, // 3rd Schedule 0014
            'is_third_schedule' => 1,
            'hs_code' => '1902.1100',
            'weight_per_piece' => 400,
            'warehouse_id' => 1,
            'variant_name' => ['Standard 400gm'],
            'variant_size' => ['400gm'],
            'variant_color' => ['-'],
            'variant_stock' => ['0'],
            'variant_sale_price' => [215],
            'variant_wholesale_price' => [210],
            'variant_purchase_price' => [0],
            'variant_conv_factor' => [10],
            'variant_is_base' => [1],
            'variant_unit' => ['Carton'],
        ]);
        $prodCtrl->store_product($p1Req);
        $prod1 = Product::where('item_name', 'Colored Macaroni Elbow 400gm')->firstOrFail();

        // Product 2: Standard Non-3rd Schedule (0006 - 18% GST on Trade + 4% FT), 250gm x 20 pcs/ctn
        $p2Req = new Request([
            'product_name' => 'Vermicelli Standard 250gm',
            'category_id' => $catId,
            'sub_category_id' => $subCatId,
            'brand_id' => $brandBake->id,
            'unit' => $unitCarton->id,
            'size_mode' => 'by_cartons',
            'pieces_per_box' => 20,
            'boxes_quantity' => 0,
            'loose_pieces' => 0,
            'sale_price_per_box' => 115,
            'purchase_price_per_piece' => 0,
            'trade_price' => 100,
            'retail_price' => 130,
            'tax_type_id' => 2, // Standard 18%
            'is_third_schedule' => 0,
            'hs_code' => '1902.1920',
            'weight_per_piece' => 250,
            'warehouse_id' => 1,
            'variant_name' => ['Standard 250gm'],
            'variant_size' => ['250gm'],
            'variant_color' => ['-'],
            'variant_stock' => ['0'],
            'variant_sale_price' => [115],
            'variant_wholesale_price' => [112],
            'variant_purchase_price' => [0],
            'variant_conv_factor' => [20],
            'variant_is_base' => [1],
            'variant_unit' => ['Carton'],
        ]);
        $prodCtrl->store_product($p2Req);
        $prod2 = Product::where('item_name', 'Vermicelli Standard 250gm')->firstOrFail();

        // Product 3: Reduced Rate (0008 - 10% GST + 4% FT), 1kg x 12 pcs/ctn
        $p3Req = new Request([
            'product_name' => 'Cooking Paste 1kg',
            'category_id' => $catId,
            'sub_category_id' => $subCatId,
            'brand_id' => $brandNational->id,
            'unit' => $unitCarton->id,
            'size_mode' => 'by_cartons',
            'pieces_per_box' => 12,
            'boxes_quantity' => 0,
            'loose_pieces' => 0,
            'sale_price_per_box' => 330,
            'purchase_price_per_piece' => 0,
            'trade_price' => 300,
            'retail_price' => 360,
            'tax_type_id' => 4, // Reduced 10%
            'is_third_schedule' => 0,
            'hs_code' => '2103.9000',
            'weight_per_piece' => 1000,
            'warehouse_id' => 1,
            'variant_name' => ['Standard 1kg'],
            'variant_size' => ['1kg'],
            'variant_color' => ['-'],
            'variant_stock' => ['0'],
            'variant_sale_price' => [330],
            'variant_wholesale_price' => [320],
            'variant_purchase_price' => [0],
            'variant_conv_factor' => [12],
            'variant_is_base' => [1],
            'variant_unit' => ['Carton'],
        ]);
        $prodCtrl->store_product($p3Req);
        $prod3 = Product::where('item_name', 'Cooking Paste 1kg')->firstOrFail();

        // Product 4: Exempt (0001 - 0% GST), 500gm x 12 pcs/ctn
        $p4Req = new Request([
            'product_name' => 'Whole Wheat Flour 500gm',
            'category_id' => $catId,
            'sub_category_id' => $subCatId,
            'brand_id' => $brandNational->id,
            'unit' => $unitCarton->id,
            'size_mode' => 'by_cartons',
            'pieces_per_box' => 12,
            'boxes_quantity' => 0,
            'loose_pieces' => 0,
            'sale_price_per_box' => 165,
            'purchase_price_per_piece' => 0,
            'trade_price' => 150,
            'retail_price' => 170,
            'tax_type_id' => 1, // Exempt 0%
            'is_third_schedule' => 0,
            'hs_code' => '1101.0010',
            'weight_per_piece' => 500,
            'warehouse_id' => 1,
            'variant_name' => ['Standard 500gm'],
            'variant_size' => ['500gm'],
            'variant_color' => ['-'],
            'variant_stock' => ['0'],
            'variant_sale_price' => [165],
            'variant_wholesale_price' => [160],
            'variant_purchase_price' => [0],
            'variant_conv_factor' => [12],
            'variant_is_base' => [1],
            'variant_unit' => ['Carton'],
        ]);
        $prodCtrl->store_product($p4Req);
        $prod4 = Product::where('item_name', 'Whole Wheat Flour 500gm')->firstOrFail();

        // Helper for variant color JSON
        $vColor = fn (Product $p) => base64_encode(json_encode(json_decode($p->color, true)[0]));

        // 7. Purchases (via PurchaseController::store)
        $purchCtrl = app(PurchaseController::class);

        // Purchase #1: 3rd Sched + Standard with Split Discounts + 0.1% WHT + Partial Bank Payment
        $pur1Req = new Request([
            'branch_id' => $branch->id,
            'warehouse_id' => 1,
            'vendor_id' => $vendor1->id,
            'purchase_date' => '2026-12-01',
            'fbr_invoice_number' => 'FBR-BP-1001',
            'note' => 'Audit Purchase #1 - 3rd Sched & Standard with Split Discounts',
            'action' => 'approve',
            'product_id' => [$prod1->id, $prod2->id],
            'color' => [$vColor($prod1), $vColor($prod2)],
            'size_mode' => ['by_cartons', 'by_cartons'],
            'pieces_per_box' => [10, 20],
            'boxes_qty' => [10, 10],
            'loose_qty' => [0, 0],
            'unit' => ['Carton', 'Carton'],
            'qty' => [100, 200], // 10 cartons each -> 100 pcs prod1, 200 pcs prod2
            'price' => [200, 100], // Trade Price per piece
            'retail_price' => [250, 130],
            'batch_no' => ['MAC-B1', 'VER-B1'],
            'mfg_date' => ['2026-11-01', '2026-11-05'],
            'exp_date' => ['2027-11-01', '2027-11-05'],
            'item_discount_percent' => [15, 10],
            'item_our_disc_percent' => [5, 6],
            'item_customer_disc_percent' => [5, 4],
            'item_custom_disc_breakdown' => [
                json_encode([
                    ['head' => 'Expiry Claim', 'percent' => 3, 'amount' => 600],
                    ['head' => 'Breakage Claim', 'percent' => 2, 'amount' => 400],
                ]),
                json_encode([]),
            ],
            'is_third_schedule' => [1, 0],
            'item_tax_type_id' => [3, 2],
            'gst_percent' => [18, 18],
            'item_wht_percent' => [0.10, 0.10],
            'payment_account_id' => [$bankAccount->id],
            'payment_amount' => [20000],
        ]);
        $purchCtrl->store($pur1Req);
        $pur1 = Purchase::orderBy('id', 'desc')->firstOrFail();

        // Purchase #2: Reduced 10% + Exempt 0% (Credit)
        $pur2Req = new Request([
            'branch_id' => $branch->id,
            'warehouse_id' => 1,
            'vendor_id' => $vendor2->id,
            'purchase_date' => '2026-12-02',
            'fbr_invoice_number' => 'FBR-NF-2001',
            'note' => 'Audit Purchase #2 - Reduced 10% & Exempt 0%',
            'action' => 'approve',
            'product_id' => [$prod3->id, $prod4->id],
            'color' => [$vColor($prod3), $vColor($prod4)],
            'size_mode' => ['by_cartons', 'by_cartons'],
            'pieces_per_box' => [12, 12],
            'boxes_qty' => [5, 5],
            'loose_qty' => [0, 0],
            'unit' => ['Carton', 'Carton'],
            'qty' => [60, 60], // 5 cartons each -> 60 pcs prod3, 60 pcs prod4
            'price' => [300, 150],
            'retail_price' => [360, 170],
            'batch_no' => ['PST-B1', 'FLR-B1'],
            'mfg_date' => ['2026-11-10', '2026-11-15'],
            'exp_date' => ['2027-11-10', '2027-06-15'],
            'item_discount_percent' => [5, 0],
            'item_our_disc_percent' => [5, 0],
            'item_customer_disc_percent' => [0, 0],
            'is_third_schedule' => [0, 0],
            'item_tax_type_id' => [4, 1],
            'gst_percent' => [10, 0],
            'item_wht_percent' => [0.10, 0.10],
        ]);
        $purchCtrl->store($pur2Req);
        $pur2 = Purchase::orderBy('id', 'desc')->firstOrFail();

        // 8. Purchase Return #1 (1 carton = 10 pcs of Macaroni from Purchase #1)
        $purchCtrl->storeReturn(new Request([
            'branch_id' => $branch->id,
            'purchase_id' => $pur1->id,
            'vendor_id' => $vendor1->id,
            'warehouse_id' => 1,
            'return_date' => '2026-12-03',
            'return_reason' => 'Damaged carton on receipt',
            'product_id' => [$prod1->id],
            'color' => [$vColor($prod1)],
            'unit' => ['piece'],
            'qty' => [10],
            'price' => [170], // Trade 200 minus 15% disc
            'item_discount' => [0],
            'extra_discount' => 0,
            'remarks' => 'Audit Purchase Return 1 carton (10 pcs)',
        ]));

        // 9. Sales (via SaleController::store & confirmBooking)
        $saleCtrl = app(SaleController::class);

        // Sale #1: Registered Filer (Al-Madina), 3rd Sched + Standard, Reg/Sp Disc, 0.5% Adv Tax, Partial Cash
        $saleCtrl->store(new Request([
            'branch_id' => $branch->id,
            'action' => 'post',
            'customer' => $custFiler->id,
            'sales_officer_id' => $booker->id,
            'order_booker_id' => $booker->id,
            'salesman_id' => $salesman->id,
            'sale_date' => '2026-12-03 11:00:00',
            'warehouse_id' => [1, 1],
            'product_id' => [$prod1->id, $prod2->id],
            'color' => [$vColor($prod1), $vColor($prod2)],
            'batch_no' => ['MAC-B1', 'VER-B1'],
            'qty' => ['3', '4'], // 3 ctn (30 pcs) + 4 ctn (80 pcs)
            'total_pieces' => [30, 80],
            'sub_unit_mode' => ['pcs', 'pcs'],
            'price_per_piece' => [215, 115],
            'retail_price' => [250, 130],
            'reg_disc_percent' => [2, 3],
            'sp_disc_percent' => [1, 0],
            'sales_tax_percent' => [18, 18],
            'is_third_schedule' => [1, 0],
            'total_extra_cost' => 100,
            'receipt_account_id' => [$cashAccount->id],
            'receipt_amount' => [10000],
            'cash' => 10000,
        ]));
        $sale1 = Sale::orderBy('id', 'desc')->firstOrFail();

        // Sale #2: Unregistered Non-Filer (Khakasar Mart), Standard + Reduced + Exempt -> 4% FT + 2.5% Adv Tax (Credit)
        $saleCtrl->store(new Request([
            'branch_id' => $branch->id,
            'action' => 'post',
            'customer' => $custNonFiler->id,
            'sales_officer_id' => $booker->id,
            'order_booker_id' => $booker->id,
            'salesman_id' => $salesman->id,
            'sale_date' => '2026-12-04 14:30:00',
            'warehouse_id' => [1, 1, 1],
            'product_id' => [$prod2->id, $prod3->id, $prod4->id],
            'color' => [$vColor($prod2), $vColor($prod3), $vColor($prod4)],
            'batch_no' => ['VER-B1', 'PST-B1', 'FLR-B1'],
            'qty' => ['2', '2', '2'], // 40 pcs, 24 pcs, 24 pcs
            'total_pieces' => [40, 24, 24],
            'sub_unit_mode' => ['pcs', 'pcs', 'pcs'],
            'price_per_piece' => [115, 330, 165],
            'retail_price' => [130, 360, 170],
            'trade_activity' => [0, 120, 0],
            'reg_disc_percent' => [0, 2, 0],
            'sp_disc_percent' => [0, 0, 0],
            'sales_tax_percent' => [18, 10, 0],
            'is_third_schedule' => [0, 0, 0],
            'cash' => 0,
        ]));
        $sale2 = Sale::orderBy('id', 'desc')->firstOrFail();

        // Sale #3: Quotation -> Confirmed Sale via confirmBooking
        $saleCtrl->store(new Request([
            'branch_id' => $branch->id,
            'action' => 'quotation',
            'customer' => $custFiler->id,
            'sales_officer_id' => $booker->id,
            'sale_date' => '2026-12-05 09:30:00',
            'warehouse_id' => [1],
            'product_id' => [$prod1->id],
            'color' => [$vColor($prod1)],
            'batch_no' => ['MAC-B1'],
            'qty' => ['1'],
            'total_pieces' => [10],
            'sub_unit_mode' => ['pcs'],
            'price_per_piece' => [215],
            'retail_price' => [250],
            'reg_disc_percent' => [0],
            'sp_disc_percent' => [0],
            'sales_tax_percent' => [18],
            'is_third_schedule' => [1],
        ]));
        $quotSale = Sale::orderBy('id', 'desc')->firstOrFail();
        $saleCtrl->confirmBooking($quotSale->id);
        $sale3 = $quotSale->fresh();

        // 10. Sale Returns (via SaleReturnController::processSaleReturn)
        $srCtrl = app(SaleReturnController::class);

        // Sale Return #1: Partial Fresh Return (10 pcs Vermicelli from Sale #1)
        $srCtrl->processSaleReturn(new Request([
            'branch_id' => $branch->id,
            'sale_id' => $sale1->id,
            'customer_id' => $custFiler->id,
            'warehouse_id' => 1,
            'return_date' => '2026-12-05',
            'return_type' => 'fresh',
            'product_id' => [$prod2->id],
            'color' => [$vColor($prod2)],
            'qty' => ['0.10'], // or total_pieces = 10
            'total_pieces' => [10],
            'price' => [115],
            'item_return_type' => ['fresh'],
            'remarks' => 'Partial Fresh Return 10 pcs Vermicelli',
        ]));

        // Sale Return #2: Damaged Return (5 pcs Cooking Paste from Sale #2)
        $srCtrl->processSaleReturn(new Request([
            'branch_id' => $branch->id,
            'sale_id' => $sale2->id,
            'customer_id' => $custNonFiler->id,
            'warehouse_id' => 1,
            'return_date' => '2026-12-05',
            'return_type' => 'damage',
            'product_id' => [$prod3->id],
            'color' => [$vColor($prod3)],
            'qty' => ['0.5'],
            'total_pieces' => [5],
            'price' => [330],
            'item_return_type' => ['damage'],
            'remarks' => 'Damaged Return 5 pcs Cooking Paste',
        ]));

        // 11. POS Exchange Flow: Sale #4a + Exchange Sale #4b
        $saleCtrl->store(new Request([
            'branch_id' => $branch->id,
            'action' => 'post',
            'source' => 'pos',
            'customer' => $custCash->id,
            'sale_date' => '2026-12-06 10:00:00',
            'warehouse_id' => [1],
            'product_id' => [$prod1->id],
            'color' => [$vColor($prod1)],
            'batch_no' => ['MAC-B1'],
            'qty' => ['1'],
            'total_pieces' => [10],
            'sub_unit_mode' => ['pcs'],
            'price_per_piece' => [215],
            'retail_price' => [250],
            'sales_tax_percent' => [18],
            'is_third_schedule' => [1],
            'receipt_account_id' => [$cashAccount->id],
            'receipt_amount' => [2665],
            'cash' => 2665,
        ]));
        $sale4a = Sale::orderBy('id', 'desc')->firstOrFail();

        // Exchange: Return 5 pcs Macaroni from $sale4a, buy 12 pcs Cooking Paste
        $saleCtrl->store(new Request([
            'branch_id' => $branch->id,
            'action' => 'post',
            'source' => 'pos',
            'customer' => $custCash->id,
            'sale_date' => '2026-12-06 12:00:00',
            'warehouse_id' => [1],
            'product_id' => [$prod3->id],
            'color' => [$vColor($prod3)],
            'batch_no' => ['PST-B1'],
            'qty' => ['1'],
            'total_pieces' => [12],
            'sub_unit_mode' => ['pcs'],
            'price_per_piece' => [330],
            'retail_price' => [360],
            'sales_tax_percent' => [10],
            'is_third_schedule' => [0],
            'return_product_id' => [$prod1->id],
            'original_sale_id' => [$sale4a->id],
            'return_qty' => [5],
            'return_price' => [215],
            'return_color' => [$vColor($prod1)],
            'return_is_manual' => ['0'],
            'receipt_account_id' => [$cashAccount->id],
            'receipt_amount' => [3550],
            'cash' => 3550,
        ]));

        // 12. Vouchers (Receipt, Payment, Expense) via VoucherController
        $vouchCtrl = app(VoucherController::class);

        // Receipt Voucher: 5,000 Cash from Al-Madina
        $vouchCtrl->store_rec_vochers(new Request([
            'vendor_type' => 'customer',
            'vendor_id' => $custFiler->id,
            'receipt_date' => '2026-12-06',
            'entry_date' => '2026-12-06',
            'remarks' => 'Audit Receipt from Al-Madina',
            'row_account_id' => [$cashAccount->id],
            'row_account_head' => [$cashAccount->head_id],
            'amount' => [5000],
            'total_amount' => 5000,
            'narration_text' => ['Cash collection against INV-0001'],
            'narration_id' => [''],
            'reference_no' => ['CHQ-001'],
        ]));

        // Payment Voucher: 15,000 Bank to Bake Parlor
        $vouchCtrl->store_Pay_vochers(new Request([
            'header_account_id' => $bankAccount->id,
            'header_account_head' => $bankAccount->head_id,
            'receipt_date' => '2026-12-06',
            'entry_date' => '2026-12-06',
            'remarks' => 'Audit Payment to Bake Parlor',
            'vendor_type' => ['vendor'],
            'vendor_id' => [$vendor1->id],
            'amount' => [15000],
            'total_amount' => 15000,
            'narration_text' => ['Bank transfer against PUR-001'],
            'narration_id' => [''],
            'reference_no' => ['UBL-TRF-99'],
        ]));

        // Expense Voucher: Freight 3,500 + Rent 10,000 paid via Cash
        $vouchCtrl->store_expense_vochers(new Request([
            'vendor_type' => 'account',
            'vendor_id' => $cashAccount->id,
            'entry_date' => '2026-12-06',
            'remarks' => 'Audit Operating Expenses',
            'row_account_id' => [$expCatFreight->id, $expCatRent->id],
            'amount' => [3500, 10000],
            'narration_text' => ['Inbound delivery freight', 'Monthly shop & store rent'],
        ]));
    }
}
