<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Database;
use App\Core\Lang;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;

/**
 * Admin Printing Partners CRUD Controller (for Print-on-Demand)
 */
final class PartnerController extends AdminBaseController
{
    public function index(Request $request, array $params = []): void
    {
        $this->requirePermission('manage_fulfillment');

        $partners = Database::fetchAll(
            'SELECT pp.*,
                    (SELECT COUNT(*) FROM fulfillment_tasks ft WHERE ft.printing_partner_id = pp.id) AS total_jobs
             FROM printing_partners pp
             ORDER BY pp.is_active DESC, pp.name ASC'
        );

        $this->renderAdmin('admin/partners/index', [
            'pageTitle' => Lang::get('admin.printing_partners'),
            'activeNav' => 'partners',
            'partners'  => $partners,
        ]);
    }

    public function store(Request $request, array $params = []): void
    {
        $this->requirePermission('manage_fulfillment');

        $name = trim((string) $request->post('name', ''));
        $contact = trim((string) $request->post('contact_person', ''));
        $mobile = trim((string) $request->post('mobile', ''));
        $address = trim((string) $request->post('address', ''));
        $notes = trim((string) $request->post('notes', ''));

        if ($name === '' || $mobile === '') {
            Session::flash('error', Lang::get('validation.required'));
            Response::redirect('/admin/printing-partners');
        }

        Database::insert(
            'INSERT INTO printing_partners (name, contact_person, mobile, address, notes, is_active)
             VALUES (:name, :cp, :mob, :addr, :notes, 1)',
            [
                'name'  => $name,
                'cp'    => $contact !== '' ? $contact : null,
                'mob'   => $mobile,
                'addr'  => $address !== '' ? $address : null,
                'notes' => $notes !== '' ? $notes : null,
            ]
        );

        Session::flash('success', Lang::get('admin.saved_ok'));
        Response::redirect('/admin/printing-partners');
    }

    public function update(Request $request, array $params = []): void
    {
        $this->requirePermission('manage_fulfillment');
        $id = (int) ($params['id'] ?? 0);

        $name = trim((string) $request->post('name', ''));
        $contact = trim((string) $request->post('contact_person', ''));
        $mobile = trim((string) $request->post('mobile', ''));
        $address = trim((string) $request->post('address', ''));
        $notes = trim((string) $request->post('notes', ''));
        $isActive = $request->post('is_active') ? 1 : 0;

        if ($name === '' || $mobile === '') {
            Session::flash('error', Lang::get('validation.required'));
            Response::redirect('/admin/printing-partners');
        }

        Database::execute(
            'UPDATE printing_partners
             SET name = :name, contact_person = :cp, mobile = :mob, address = :addr, notes = :notes, is_active = :active
             WHERE id = :id',
            [
                'name'   => $name,
                'cp'     => $contact !== '' ? $contact : null,
                'mob'    => $mobile,
                'addr'   => $address !== '' ? $address : null,
                'notes'  => $notes !== '' ? $notes : null,
                'active' => $isActive,
                'id'     => $id,
            ]
        );

        Session::flash('success', Lang::get('admin.saved_ok'));
        Response::redirect('/admin/printing-partners');
    }

    public function toggle(Request $request, array $params = []): void
    {
        $this->requirePermission('manage_fulfillment');
        $id = (int) ($params['id'] ?? 0);

        Database::execute('UPDATE printing_partners SET is_active = 1 - is_active WHERE id = :id', ['id' => $id]);
        Session::flash('success', Lang::get('admin.saved_ok'));
        Response::redirect('/admin/printing-partners');
    }
}
