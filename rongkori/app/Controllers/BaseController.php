<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Lang;
use App\Core\Response;
use App\Core\Session;
use App\Services\SettingsService;

/**
 * Base Controller providing shared bilingual view state.
 */
abstract class BaseController
{
    protected function render(string $view, array $data = [], ?string $layout = 'layouts/main', int $statusCode = 200): void
    {
        $cart = Session::get('cart', []);
        $cartCount = 0;
        if (is_array($cart)) {
            foreach ($cart as $item) {
                $cartCount += (int) ($item['quantity'] ?? 0);
            }
        }

        $shared = [
            'currentLang' => Lang::current(),
            'settings'    => SettingsService::all(),
            'cartCount'   => $cartCount,
        ];

        Response::view($view, array_merge($shared, $data), $layout, $statusCode);
    }
}
