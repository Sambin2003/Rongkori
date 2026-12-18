<?php
declare(strict_types=1);

use App\Controllers\CartController;
use App\Controllers\CatalogController;
use App\Controllers\CheckoutController;
use App\Controllers\HomeController;
use App\Controllers\PageController;
use App\Controllers\SeoController;
use App\Core\Router;
use App\Middleware\CsrfMiddleware;

/**
 * Customer-facing Web Routes (Phases 1–6)
 */
return static function (Router $router): void {
    // Homepage & Language Switching
    $router->get('/', [HomeController::class, 'index']);
    $router->get('/lang/{lang}', [HomeController::class, 'switchLanguage']);

    // SEO Sitemap & Robots
    $router->get('/sitemap.xml', [SeoController::class, 'sitemap']);
    $router->get('/robots.txt', [SeoController::class, 'robots']);

    // Catalog, Categories & Product Details
    $router->get('/shop', [CatalogController::class, 'index']);
    $router->get('/category/{slug}', [CatalogController::class, 'category']);
    $router->get('/product/{slug}', [CatalogController::class, 'show']);

    // Shopping Cart (CSRF-protected mutations)
    $router->get('/cart', [CartController::class, 'index']);
    $router->post('/cart/add', [CartController::class, 'add'], [CsrfMiddleware::class]);
    $router->post('/cart/update', [CartController::class, 'update'], [CsrfMiddleware::class]);
    $router->post('/cart/remove', [CartController::class, 'remove'], [CsrfMiddleware::class]);
    $router->post('/cart/coupon', [CartController::class, 'coupon'], [CsrfMiddleware::class]);

    // Guest Checkout & Order Confirmation
    $router->get('/checkout', [CheckoutController::class, 'index']);
    $router->post('/checkout', [CheckoutController::class, 'store'], [CsrfMiddleware::class]);
    $router->get('/order-confirmation/{uuid}', [CheckoutController::class, 'confirmation']);

    // Editable CMS Static Pages & Order Tracking
    $router->get('/page/{slug}', [PageController::class, 'show']);
    $router->get('/track-order', [PageController::class, 'trackOrder']);
};
