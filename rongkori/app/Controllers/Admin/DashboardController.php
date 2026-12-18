<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Lang;
use App\Core\Request;
use App\Services\AdminDashboardService;

/**
 * Admin Dashboard Overview Controller
 */
final class DashboardController extends AdminBaseController
{
    public function index(Request $request, array $params = []): void
    {
        $overview = AdminDashboardService::overview();

        $this->renderAdmin('admin/dashboard/index', [
            'pageTitle' => Lang::get('admin.dashboard'),
            'activeNav' => 'dashboard',
            'overview'  => $overview,
        ]);
    }
}
