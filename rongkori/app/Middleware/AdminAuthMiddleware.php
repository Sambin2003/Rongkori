<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Core\Request;
use App\Core\Response;
use App\Services\AdminAuthService;

/**
 * Protects all /admin/* routes requiring an authenticated administrator.
 */
final class AdminAuthMiddleware
{
    public function handle(Request $request): void
    {
        if (!AdminAuthService::check()) {
            if (!AdminAuthService::hasAnyAdmin()) {
                Response::redirect('/admin/setup');
            }
            Response::redirect('/admin/login');
        }
    }
}
