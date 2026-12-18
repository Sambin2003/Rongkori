<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Lang;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Services\BackupService;

/**
 * Super Admin Database Snapshot Backup Controller
 */
final class BackupController extends AdminBaseController
{
    public function index(Request $request, array $params = []): void
    {
        $this->requirePermission('manage_all');

        $this->renderAdmin('admin/backups/index', [
            'pageTitle' => Lang::get('admin.backups'),
            'activeNav' => 'backups',
            'backups'   => BackupService::listBackups(),
        ]);
    }

    public function create(Request $request, array $params = []): void
    {
        $this->requirePermission('manage_all');

        try {
            $res = BackupService::createSnapshot();
            Session::flash($res['ok'] ? 'success' : 'error', $res['ok'] ? Lang::get('admin.backup_created') : Lang::get('errors.500_heading'));
        } catch (\Throwable $e) {
            Session::flash('error', $e->getMessage());
        }

        Response::redirect('/admin/backups');
    }

    public function download(Request $request, array $params = []): void
    {
        $this->requirePermission('manage_all');
        $file = (string) ($params['file'] ?? '');
        $path = BackupService::resolveBackupFile($file);

        if ($path === null) {
            Response::abort(404);
            return;
        }

        header('Content-Type: application/sql; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . basename($path) . '"');
        header('Content-Length: ' . (string) filesize($path));
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store');
        readfile($path);
        exit;
    }

    public function delete(Request $request, array $params = []): void
    {
        $this->requirePermission('manage_all');
        $file = (string) ($params['file'] ?? '');
        $path = BackupService::resolveBackupFile($file);

        if ($path !== null && @unlink($path)) {
            Session::flash('success', Lang::get('admin.deleted_ok'));
        } else {
            Session::flash('error', Lang::get('errors.404_heading'));
        }

        Response::redirect('/admin/backups');
    }
}
