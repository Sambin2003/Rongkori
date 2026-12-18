<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Database;
use App\Core\Lang;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Services\UploadService;

/**
 * Admin Category Management Controller
 */
final class CategoryController extends AdminBaseController
{
    public function index(Request $request, array $params = []): void
    {
        $this->requirePermission('manage_catalog');

        $categories = Database::fetchAll(
            'SELECT c.*, COUNT(p.id) AS product_count
             FROM categories c
             LEFT JOIN products p ON p.category_id = c.id AND p.deleted_at IS NULL
             GROUP BY c.id
             ORDER BY c.sort_order ASC, c.id ASC'
        );

        $this->renderAdmin('admin/categories/index', [
            'pageTitle'  => Lang::get('admin.categories'),
            'activeNav'  => 'categories',
            'categories' => $categories,
        ]);
    }

    public function create(Request $request, array $params = []): void
    {
        $this->requirePermission('manage_catalog');

        $this->renderAdmin('admin/categories/form', [
            'pageTitle' => Lang::get('admin.add_category'),
            'activeNav' => 'categories',
            'category'  => null,
        ]);
    }

    public function store(Request $request, array $params = []): void
    {
        $this->requirePermission('manage_catalog');

        $nameBn = trim((string) $request->post('name_bn', ''));
        $nameEn = trim((string) $request->post('name_en', ''));
        $slug = $this->slugify((string) $request->post('slug', '') ?: $nameEn);

        if ($nameBn === '' || $nameEn === '') {
            Session::flash('error', Lang::get('validation.required'));
            Response::redirect('/admin/categories/create');
        }

        $imagePath = null;
        if (!empty($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
            $up = UploadService::uploadPublicImage($_FILES['image'], 'categories');
            if (!$up['ok']) {
                Session::flash('error', Lang::get('admin.upload_invalid'));
                Response::redirect('/admin/categories/create');
            }
            $imagePath = $up['path'];
        }

        Database::insert(
            'INSERT INTO categories (slug, name_bn, name_en, description_bn, description_en, image_path, sort_order, is_active)
             VALUES (:slug, :name_bn, :name_en, :desc_bn, :desc_en, :img, :sort, :active)',
            [
                'slug'    => $slug,
                'name_bn' => $nameBn,
                'name_en' => $nameEn,
                'desc_bn' => trim((string) $request->post('description_bn', '')),
                'desc_en' => trim((string) $request->post('description_en', '')),
                'img'     => $imagePath,
                'sort'    => (int) $request->post('sort_order', 0),
                'active'  => $request->post('is_active') ? 1 : 0,
            ]
        );

        Session::flash('success', Lang::get('admin.saved_ok'));
        Response::redirect('/admin/categories');
    }

    public function edit(Request $request, array $params = []): void
    {
        $this->requirePermission('manage_catalog');
        $id = (int) ($params['id'] ?? 0);
        $category = Database::fetch('SELECT * FROM categories WHERE id = :id LIMIT 1', ['id' => $id]);

        if ($category === null) {
            Response::abort(404);
            return;
        }

        $this->renderAdmin('admin/categories/form', [
            'pageTitle' => Lang::get('admin.edit_category'),
            'activeNav' => 'categories',
            'category'  => $category,
        ]);
    }

    public function update(Request $request, array $params = []): void
    {
        $this->requirePermission('manage_catalog');
        $id = (int) ($params['id'] ?? 0);
        $existing = Database::fetch('SELECT * FROM categories WHERE id = :id LIMIT 1', ['id' => $id]);

        if ($existing === null) {
            Response::abort(404);
            return;
        }

        $nameBn = trim((string) $request->post('name_bn', ''));
        $nameEn = trim((string) $request->post('name_en', ''));
        $slug = $this->slugify((string) $request->post('slug', '') ?: $nameEn);

        if ($nameBn === '' || $nameEn === '') {
            Session::flash('error', Lang::get('validation.required'));
            Response::redirect('/admin/categories/edit/' . $id);
        }

        $imagePath = $existing['image_path'];
        if (!empty($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
            $up = UploadService::uploadPublicImage($_FILES['image'], 'categories');
            if (!$up['ok']) {
                Session::flash('error', Lang::get('admin.upload_invalid'));
                Response::redirect('/admin/categories/edit/' . $id);
            }
            UploadService::deletePublicFile($imagePath);
            $imagePath = $up['path'];
        }

        Database::execute(
            'UPDATE categories
             SET slug = :slug, name_bn = :name_bn, name_en = :name_en,
                 description_bn = :desc_bn, description_en = :desc_en,
                 image_path = :img, sort_order = :sort, is_active = :active
             WHERE id = :id',
            [
                'slug'    => $slug,
                'name_bn' => $nameBn,
                'name_en' => $nameEn,
                'desc_bn' => trim((string) $request->post('description_bn', '')),
                'desc_en' => trim((string) $request->post('description_en', '')),
                'img'     => $imagePath,
                'sort'    => (int) $request->post('sort_order', 0),
                'active'  => $request->post('is_active') ? 1 : 0,
                'id'      => $id,
            ]
        );

        Session::flash('success', Lang::get('admin.saved_ok'));
        Response::redirect('/admin/categories');
    }

    public function delete(Request $request, array $params = []): void
    {
        $this->requirePermission('manage_catalog');
        $id = (int) ($params['id'] ?? 0);

        $count = (int) Database::fetchColumn(
            'SELECT COUNT(*) FROM products WHERE category_id = :id AND deleted_at IS NULL',
            ['id' => $id]
        );

        if ($count > 0) {
            Session::flash('error', Lang::get('admin.cat_has_products'));
            Response::redirect('/admin/categories');
        }

        $cat = Database::fetch('SELECT image_path FROM categories WHERE id = :id LIMIT 1', ['id' => $id]);
        if ($cat !== null) {
            Database::execute('DELETE FROM categories WHERE id = :id', ['id' => $id]);
            UploadService::deletePublicFile($cat['image_path']);
            Session::flash('success', Lang::get('admin.deleted_ok'));
        }

        Response::redirect('/admin/categories');
    }

    private function slugify(string $raw): string
    {
        $slug = strtolower(trim((string) preg_replace('/[^a-zA-Z0-9]+/', '-', $raw), '-'));
        return $slug !== '' ? $slug : 'cat-' . bin2hex(random_bytes(3));
    }
}
