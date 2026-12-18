<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Core\Csrf;
use App\Core\Lang;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;

/**
 * Verifies CSRF tokens on state-changing POST requests.
 */
final class CsrfMiddleware
{
    public function handle(Request $request): void
    {
        if (!$request->isPost()) {
            return;
        }

        if (!Csrf::verify()) {
            Session::flash('error', Lang::get('validation.csrf_invalid'));
            $referer = $_SERVER['HTTP_REFERER'] ?? '/';
            Response::redirect((string) $referer);
        }
    }
}
