<?php
declare(strict_types=1);

use App\Controllers\Admin\AuthController;
use App\Controllers\Admin\BackupController;
use App\Controllers\Admin\CategoryController;
use App\Controllers\Admin\CouponController;
use App\Controllers\Admin\CourierController;
use App\Controllers\Admin\CustomerController;
use App\Controllers\Admin\DashboardController;
use App\Controllers\Admin\FulfillmentController;
use App\Controllers\Admin\InventoryController;
use App\Controllers\Admin\OrderController;
use App\Controllers\Admin\PageController;
use App\Controllers\Admin\PartnerController;
use App\Controllers\Admin\PaymentController;
use App\Controllers\Admin\ProductController;
use App\Controllers\Admin\SettingsController;
use App\Core\Router;
use App\Middleware\AdminAuthMiddleware;
use App\Middleware\CsrfMiddleware;

/**
 * Admin Panel Routes (Phases 3–5)
 */
return static function (Router $router): void {
    // Public Admin Auth & Locked One-Time Setup
    $router->get('/admin/login', [AuthController::class, 'showLogin']);
    $router->post('/admin/login', [AuthController::class, 'login'], [CsrfMiddleware::class]);
    $router->get('/admin/setup', [AuthController::class, 'showSetup']);
    $router->post('/admin/setup', [AuthController::class, 'setup'], [CsrfMiddleware::class]);

    // Protected Admin Routes
    $auth = [AdminAuthMiddleware::class];
    $authCsrf = [AdminAuthMiddleware::class, CsrfMiddleware::class];

    $router->post('/admin/logout', [AuthController::class, 'logout'], $authCsrf);
    $router->get('/admin/password', [AuthController::class, 'showPassword'], $auth);
    $router->post('/admin/password', [AuthController::class, 'updatePassword'], $authCsrf);

    $router->get('/admin', [DashboardController::class, 'index'], $auth);

    // Orders & Printable Invoices
    $router->get('/admin/orders', [OrderController::class, 'index'], $auth);
    $router->get('/admin/orders/{id}', [OrderController::class, 'show'], $auth);
    $router->post('/admin/orders/{id}/status', [OrderController::class, 'updateStatus'], $authCsrf);
    $router->get('/admin/orders/{id}/invoice', [OrderController::class, 'invoice'], $auth);
    $router->post('/admin/orders/{id}/dispatch', [CourierController::class, 'dispatchOrder'], $authCsrf);

    // Fulfillment (POD & Own Stock), Printing Partners & Couriers
    $router->get('/admin/fulfillment', [FulfillmentController::class, 'index'], $auth);
    $router->post('/admin/fulfillment/{id}/update', [FulfillmentController::class, 'updateTask'], $authCsrf);

    $router->get('/admin/printing-partners', [PartnerController::class, 'index'], $auth);
    $router->post('/admin/printing-partners', [PartnerController::class, 'store'], $authCsrf);
    $router->post('/admin/printing-partners/{id}/update', [PartnerController::class, 'update'], $authCsrf);
    $router->post('/admin/printing-partners/{id}/toggle', [PartnerController::class, 'toggle'], $authCsrf);

    $router->get('/admin/couriers', [CourierController::class, 'index'], $auth);
    $router->post('/admin/couriers', [CourierController::class, 'storeCourier'], $authCsrf);
    $router->post('/admin/couriers/{id}/toggle', [CourierController::class, 'toggleCourier'], $authCsrf);
    $router->post('/admin/shipping/{id}/update', [CourierController::class, 'updateShipment'], $authCsrf);

    // Manual Payments Verification, COD Collect, Refunds & Protected Proof Viewer
    $router->get('/admin/payments', [PaymentController::class, 'index'], $auth);
    $router->post('/admin/payments/{id}/approve', [PaymentController::class, 'approve'], $authCsrf);
    $router->post('/admin/payments/{id}/reject', [PaymentController::class, 'reject'], $authCsrf);
    $router->post('/admin/payments/{id}/collect-cod', [PaymentController::class, 'collectCod'], $authCsrf);
    $router->post('/admin/payments/{id}/refund', [PaymentController::class, 'refund'], $authCsrf);
    $router->get('/admin/payment-proof/{id}', [PaymentController::class, 'viewProof'], $auth);

    // Customers & Coupons
    $router->get('/admin/customers', [CustomerController::class, 'index'], $auth);
    $router->get('/admin/customers/{id}', [CustomerController::class, 'show'], $auth);
    $router->get('/admin/coupons', [CouponController::class, 'index'], $auth);
    $router->post('/admin/coupons', [CouponController::class, 'store'], $authCsrf);
    $router->post('/admin/coupons/{id}/toggle', [CouponController::class, 'toggle'], $authCsrf);
    $router->post('/admin/coupons/{id}/delete', [CouponController::class, 'delete'], $authCsrf);

    // Products CRUD & Media
    $router->get('/admin/products', [ProductController::class, 'index'], $auth);
    $router->get('/admin/products/create', [ProductController::class, 'create'], $auth);
    $router->post('/admin/products/create', [ProductController::class, 'store'], $authCsrf);
    $router->get('/admin/products/edit/{id}', [ProductController::class, 'edit'], $auth);
    $router->post('/admin/products/edit/{id}', [ProductController::class, 'update'], $authCsrf);
    $router->post('/admin/products/delete/{id}', [ProductController::class, 'delete'], $authCsrf);
    $router->post('/admin/products/delete-image/{imageId}', [ProductController::class, 'deleteImage'], $authCsrf);

    // Categories CRUD
    $router->get('/admin/categories', [CategoryController::class, 'index'], $auth);
    $router->get('/admin/categories/create', [CategoryController::class, 'create'], $auth);
    $router->post('/admin/categories/create', [CategoryController::class, 'store'], $authCsrf);
    $router->get('/admin/categories/edit/{id}', [CategoryController::class, 'edit'], $auth);
    $router->post('/admin/categories/edit/{id}', [CategoryController::class, 'update'], $authCsrf);
    $router->post('/admin/categories/delete/{id}', [CategoryController::class, 'delete'], $authCsrf);

    // Inventory & Stock Movements
    $router->get('/admin/inventory', [InventoryController::class, 'index'], $auth);
    $router->post('/admin/inventory/adjust', [InventoryController::class, 'adjust'], $authCsrf);

    // Editable Static CMS Pages & Settings
    $router->get('/admin/pages', [PageController::class, 'index'], $auth);
    $router->get('/admin/pages/edit/{id}', [PageController::class, 'edit'], $auth);
    $router->post('/admin/pages/edit/{id}', [PageController::class, 'update'], $authCsrf);

    $router->get('/admin/settings', [SettingsController::class, 'index'], $auth);
    $router->post('/admin/settings', [SettingsController::class, 'update'], $authCsrf);

    // Pure-PHP Database Backups (Super Admin only)
    $router->get('/admin/backups', [BackupController::class, 'index'], $auth);
    $router->post('/admin/backups/create', [BackupController::class, 'create'], $authCsrf);
    $router->get('/admin/backups/download/{file}', [BackupController::class, 'download'], $auth);
    $router->post('/admin/backups/delete/{file}', [BackupController::class, 'delete'], $authCsrf);
};
