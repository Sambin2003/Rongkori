<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Lang;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Services\AdminAuthService;

/**
 * Admin Authentication, One-Time Super Admin Setup & Password Management
 */
final class AuthController extends AdminBaseController
{
    public function showLogin(Request $request, array $params = []): void
    {
        if (AdminAuthService::check()) {
            Response::redirect('/admin');
        }

        if (!AdminAuthService::hasAnyAdmin()) {
            Response::redirect('/admin/setup');
        }

        $this->renderAdmin('admin/auth/login', [
            'pageTitle' => Lang::get('admin.login_title'),
        ], null);
    }

    public function login(Request $request, array $params = []): void
    {
        if (!AdminAuthService::hasAnyAdmin()) {
            Response::redirect('/admin/setup');
        }

        $email = (string) $request->post('email', '');
        $password = (string) $request->post('password', '');

        $res = AdminAuthService::attemptLogin($email, $password, $request->ip());
        if ($res['ok']) {
            Response::redirect('/admin');
        }

        $errKey = ($res['reason'] ?? '') === 'rate_limited' ? 'admin.login_locked' : 'admin.login_failed';
        Session::flash('error', Lang::get($errKey));
        Response::redirect('/admin/login');
    }

    public function showSetup(Request $request, array $params = []): void
    {
        if (AdminAuthService::hasAnyAdmin()) {
            Response::abort(404);
            return;
        }

        $this->renderAdmin('admin/auth/setup', [
            'pageTitle' => Lang::get('admin.setup_title'),
        ], null);
    }

    public function setup(Request $request, array $params = []): void
    {
        if (AdminAuthService::hasAnyAdmin()) {
            Response::abort(404);
            return;
        }

        $fullName = (string) $request->post('full_name', '');
        $email = (string) $request->post('email', '');
        $password = (string) $request->post('password', '');
        $confirm = (string) $request->post('confirm_password', '');

        if ($password !== $confirm) {
            Session::flash('error', Lang::get('admin.password_mismatch'));
            Response::redirect('/admin/setup');
        }

        $res = AdminAuthService::createInitialSuperAdmin($fullName, $email, $password);
        if (!$res['ok']) {
            Session::flash('error', Lang::get('validation.required'));
            Response::redirect('/admin/setup');
        }

        Session::flash('success', Lang::get('admin.setup_done'));
        Response::redirect('/admin/login');
    }

    public function logout(Request $request, array $params = []): void
    {
        AdminAuthService::logout();
        Response::redirect('/admin/login');
    }

    public function showPassword(Request $request, array $params = []): void
    {
        $this->renderAdmin('admin/auth/password', [
            'pageTitle' => Lang::get('admin.change_password'),
            'activeNav' => 'password',
        ]);
    }

    public function updatePassword(Request $request, array $params = []): void
    {
        $adminId = AdminAuthService::id();
        if ($adminId === null) {
            Response::redirect('/admin/login');
        }

        $current = (string) $request->post('current_password', '');
        $newPw = (string) $request->post('new_password', '');
        $confirm = (string) $request->post('confirm_password', '');

        if ($newPw !== $confirm) {
            Session::flash('error', Lang::get('admin.password_mismatch'));
            Response::redirect('/admin/password');
        }

        $res = AdminAuthService::changePassword($adminId, $current, $newPw);
        if (!$res['ok']) {
            $key = ($res['reason'] ?? '') === 'wrong_current' ? 'admin.wrong_current_pw' : 'admin.password_mismatch';
            Session::flash('error', Lang::get($key));
            Response::redirect('/admin/password');
        }

        Session::flash('success', Lang::get('admin.password_updated'));
        Response::redirect('/admin/password');
    }
}
