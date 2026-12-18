<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Lang;
use App\Core\Response;
use App\Core\Session;
use App\Services\AdminAuthService;
use App\Services\SettingsService;

/**
 * Base Controller for all authenticated /admin/* controllers.
 */
abstract class AdminBaseController
{
    protected function renderAdmin(string $view, array $data = [], ?string $layout = 'layouts/admin', int $statusCode = 200): void
    {
        $shared = [
            'currentLang' => Lang::current(),
            'settings'    => SettingsService::all(),
            'adminUser'   => AdminAuthService::user(),
        ];

        Response::view($view, array_merge($shared, $data), $layout, $statusCode);
    }

    protected function requirePermission(string $permission): void
    {
        if (!AdminAuthService::can($permission)) {
            Session::flash('error', Lang::get('admin.forbidden'));
            Response::redirect('/admin');
        }
    }
}
