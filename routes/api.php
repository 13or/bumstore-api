<?php

use App\Http\Controllers\Api\V1\Public\CompanyPublicController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\V1\Auth\AuthController;
use App\Http\Controllers\Api\V1\Auth\PasswordController;

// Admin
use App\Http\Controllers\Api\V1\Admin\{AdminResetPasswordController,
    CategoryController,
    CompanyController,
    CreditNoteController,
    InvoiceController,
    JournalController,
    LedgerAccountController,
    PermissionController,
    ProductController,
    ProductImportController,
    ProductPriceController,
    PointOfSaleController,
    DepotController,
    CurrencyController,
    ExchangeRateController,
    SalePaymentController,
    UnitController,
    ClientController,
    SupplierController,
    MotifController,
    StockController,
    StockMovementController,
    PurchaseController,
    SaleController,
    CashController,
    UserController,
    RoleController,
    ReportController,
    UserRoleController};

// Seller
use App\Http\Controllers\Api\V1\Seller\PosSaleController;

// Stock manager
use App\Http\Controllers\Api\V1\Stock\StockRequestController;

Route::prefix('v1')->group(function () {

    /*
    |--------------------------------------------------------------------------
    | AUTH (PUBLIC)
    |--------------------------------------------------------------------------
    */
    Route::post('auth/register', [AuthController::class, 'register']);
    Route::post('auth/login', [AuthController::class, 'login']);
    Route::post('auth/forgot-password', [PasswordController::class, 'forgot']);
    Route::post('auth/reset-password', [PasswordController::class, 'reset']);

    Route::get('media/{path}', function ($path) {
        $file = storage_path('app/public/' . $path);

        if (!file_exists($file)) {
            return response()->json(['message' => 'Image not found'], 404);
        }

        return response()->file($file);
    })->where('path', '.*');

    // PUBLIC (sans auth)
    Route::get('company', [CompanyPublicController::class, 'show']);

    Route::get('company/{path}', function ($path) {
        $file = storage_path('app/public/company/' . $path);

        if (!file_exists($file)) {
            return response()->json(['message' => 'Image not found'], 404);
        }

        return response()->file($file);
    })->where('path', '.*');


    /*
    |--------------------------------------------------------------------------
    | AUTHENTICATED (SANCTUM)
    |--------------------------------------------------------------------------
    */
    Route::middleware('auth:sanctum')->group(function () {

        Route::get('auth/me', [AuthController::class, 'me']);
        Route::post('auth/logout', [AuthController::class, 'logout']);

        /*
        |--------------------------------------------------------------------------
        | ADMIN / SYSADMIN
        |--------------------------------------------------------------------------
        */
        Route::prefix('admin')
            ->middleware('role:ROLE_ADMIN|ROLE_SYSADMIN')
            ->group(function () {

                Route::get('company', [CompanyController::class, 'show']);
                Route::post('company', [CompanyController::class, 'upsert']); // upsert
                Route::delete('company/logo', [CompanyController::class, 'deleteLogo']);

                // Paiement vente
                Route::post('sales/{sale}/pay', [SalePaymentController::class, 'pay']);

                // Journal
                Route::get('journal', [JournalController::class, 'index']);
                Route::get('journal/export/excel', [JournalController::class, 'exportExcel']);
                Route::get('journal/export/pdf', [JournalController::class, 'exportPdf']);

                // Référentiels
                Route::apiResource('categories', CategoryController::class);
                Route::apiResource('products', ProductController::class);
                Route::post('products/import', [ProductImportController::class, 'import']);
                Route::apiResource('product-prices', ProductPriceController::class);
                Route::apiResource('units', UnitController::class);
                Route::apiResource('currencies', CurrencyController::class);
                Route::apiResource('exchange-rates', ExchangeRateController::class);
                Route::apiResource('points-of-sale', PointOfSaleController::class);
                Route::apiResource('depots', DepotController::class);
                Route::apiResource('clients', ClientController::class);
                Route::apiResource('suppliers', SupplierController::class);
                Route::apiResource('motifs', MotifController::class);

                // Avoirs
                Route::apiResource('credit-notes', CreditNoteController::class)
                    ->only(['index', 'show', 'store']);

                // Stock
                Route::apiResource('stock-movements', StockMovementController::class);
                Route::get('stock-balances', [StockController::class, 'index']);
                Route::put('stock-balances/{id}', [StockController::class, 'updateMinMax']);
                Route::post('stock-balances/import-init-stock', [ProductImportController::class, 'importInitStock']);

                // Achats & ventes
                Route::apiResource('purchases', PurchaseController::class);
                Route::apiResource('sales', SaleController::class);

                Route::post('sales/{sale}/invoice/issue', [InvoiceController::class, 'issue']);
                Route::get('sales/{sale}/invoice/pdf', [InvoiceController::class, 'pdf']);

                Route::post('purchases/{purchase}/post', [PurchaseController::class, 'postPurchase']);
                Route::post('purchases/{purchase}/payments', [PurchaseController::class, 'addPayment']);
                Route::post('purchases/{purchase}/return', [PurchaseController::class, 'returnPurchase']);

                // Caisse
                Route::apiResource('cash-registers', CashController::class)
                    ->only(['index', 'store', 'show', 'update']);
                Route::post('cash-registers/{cashRegister}/transactions',
                    [CashController::class, 'storeTransaction']
                );

                // Sécurité
                Route::apiResource('users', UserController::class);
                Route::apiResource('roles', RoleController::class);
                Route::get('permissions', [PermissionController::class, 'index']);
                Route::get('users/{user}/roles', [UserRoleController::class, 'roles']);
                Route::put('users/{user}/reset-password', [AdminResetPasswordController::class, 'reset']);

                Route::put('users/{user}/roles', [UserRoleController::class, 'syncRoles']);
                Route::put('users/{user}/permissions', [UserRoleController::class, 'updatePermissions']);

                Route::apiResource('ledger-accounts', LedgerAccountController::class)
                    ->only(['index', 'store', 'update']);

                // Rapports
                Route::get('reports/sales', [ReportController::class, 'sales']);
                Route::get('reports/purchases', [ReportController::class, 'purchases']);
                Route::get('reports/cash', [ReportController::class, 'cash']);
                Route::get('reports/stock-depot', [ReportController::class, 'stockDepot']);
                Route::get('reports/stock-pos', [ReportController::class, 'stockPos']);
            });

        /*
        |--------------------------------------------------------------------------
        | SELLER
        |--------------------------------------------------------------------------
        */
        Route::prefix('seller')->middleware('role:ROLE_SELLER')
            ->group(function () {
                Route::get('pos/products', [PosSaleController::class, 'products']);
                Route::get('pos/stock', [PosSaleController::class, 'stock']);
                Route::post('pos/sales', [PosSaleController::class, 'store']);
                Route::get('pos/sales', [PosSaleController::class, 'index']);
                Route::get('pos/reports/sales', [PosSaleController::class, 'report']);
            });

        /*
        |--------------------------------------------------------------------------
        | STOCK MANAGER
        |--------------------------------------------------------------------------
        */
        Route::prefix('stock')
            ->middleware('role:ROLE_STOCK_MANAGER')
            ->group(function () {
                Route::apiResource('requests', StockRequestController::class);
                Route::get('movements', [StockMovementController::class, 'index']);
            });
    });
});
