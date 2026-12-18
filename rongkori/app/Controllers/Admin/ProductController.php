<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Database;
use App\Core\Lang;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Services\AdminAuthService;
use App\Services\UploadService;

/**
 * Admin Physical Coloring Book Product CRUD & Media Upload Controller
 */
final class ProductController extends AdminBaseController
{
    public function index(Request $request, array $params = []): void
    {
        $this->requirePermission('manage_catalog');

        $q = trim((string) $request->query('q', ''));
        $where = ['p.deleted_at IS NULL'];
        $bind = [];

        if ($q !== '') {
            $where[] = '(p.title_bn LIKE :q1 OR p.title_en LIKE :q2 OR p.sku LIKE :q3)';
            $like = '%' . $q . '%';
            $bind['q1'] = $like;
            $bind['q2'] = $like;
            $bind['q3'] = $like;
        }

        $products = Database::fetchAll(
            'SELECT p.*, c.name_bn AS cat_bn, c.name_en AS cat_en,
                    COALESCE(i.stock_quantity, 0) AS stock_quantity,
                    COALESCE(i.low_stock_threshold, 5) AS low_stock_threshold
             FROM products p
             INNER JOIN categories c ON c.id = p.category_id
             LEFT JOIN inventory i ON i.product_id = p.id
             WHERE ' . implode(' AND ', $where) . '
             ORDER BY p.id DESC',
            $bind
        );

        $this->renderAdmin('admin/products/index', [
            'pageTitle' => Lang::get('admin.products'),
            'activeNav' => 'products',
            'products'  => $products,
            'searchQ'   => $q,
        ]);
    }

    public function create(Request $request, array $params = []): void
    {
        $this->requirePermission('manage_catalog');
        $categories = Database::fetchAll('SELECT id, name_bn, name_en FROM categories ORDER BY sort_order ASC, id ASC');

        $this->renderAdmin('admin/products/form', [
            'pageTitle'  => Lang::get('admin.add_product'),
            'activeNav'  => 'products',
            'product'    => null,
            'gallery'    => [],
            'categories' => $categories,
        ]);
    }

    public function store(Request $request, array $params = []): void
    {
        $this->requirePermission('manage_catalog');
        $data = $this->extractProductInput($request);

        if ($data['title_bn'] === '' || $data['title_en'] === '' || $data['sku'] === '' || $data['category_id'] <= 0 || $data['regular_price'] <= 0) {
            Session::flash('error', Lang::get('validation.required'));
            Response::redirect('/admin/products/create');
        }

        $slug = $this->uniqueSlug($data['slug'] !== '' ? $data['slug'] : $data['title_en']);
        $coverPath = null;

        if (!empty($_FILES['cover_image']) && $_FILES['cover_image']['error'] !== UPLOAD_ERR_NO_FILE) {
            $upload = UploadService::uploadPublicImage($_FILES['cover_image'], 'products');
            if (!$upload['ok']) {
                Session::flash('error', Lang::get('admin.upload_invalid'));
                Response::redirect('/admin/products/create');
            }
            $coverPath = $upload['path'];
        }

        Database::beginTransaction();
        try {
            $productId = (int) Database::insert(
                'INSERT INTO products (
                    uuid, category_id, sku, slug, title_bn, title_en,
                    short_desc_bn, short_desc_en, full_desc_bn, full_desc_en, cover_image,
                    age_group, page_count, book_size, binding_type, paper_type, printing_style,
                    regular_price, discounted_price, fulfillment_type, status, is_featured, is_new_arrival,
                    seo_title_bn, seo_title_en, meta_desc_bn, meta_desc_en
                ) VALUES (
                    :uuid, :category_id, :sku, :slug, :title_bn, :title_en,
                    :short_desc_bn, :short_desc_en, :full_desc_bn, :full_desc_en, :cover_image,
                    :age_group, :page_count, :book_size, :binding_type, :paper_type, :printing_style,
                    :regular_price, :discounted_price, :fulfillment_type, :status, :is_featured, :is_new_arrival,
                    :seo_title_bn, :seo_title_en, :meta_desc_bn, :meta_desc_en
                )',
                [
                    'uuid'             => AdminAuthService::generateUuidV4(),
                    'category_id'      => $data['category_id'],
                    'sku'              => $data['sku'],
                    'slug'             => $slug,
                    'title_bn'         => $data['title_bn'],
                    'title_en'         => $data['title_en'],
                    'short_desc_bn'    => $data['short_desc_bn'],
                    'short_desc_en'    => $data['short_desc_en'],
                    'full_desc_bn'     => $data['full_desc_bn'],
                    'full_desc_en'     => $data['full_desc_en'],
                    'cover_image'      => $coverPath,
                    'age_group'        => $data['age_group'],
                    'page_count'       => $data['page_count'],
                    'book_size'        => $data['book_size'],
                    'binding_type'     => $data['binding_type'],
                    'paper_type'       => $data['paper_type'],
                    'printing_style'   => $data['printing_style'],
                    'regular_price'    => $data['regular_price'],
                    'discounted_price' => $data['discounted_price'],
                    'fulfillment_type' => $data['fulfillment_type'],
                    'status'           => $data['status'],
                    'is_featured'      => $data['is_featured'],
                    'is_new_arrival'   => $data['is_new_arrival'],
                    'seo_title_bn'     => $data['seo_title_bn'],
                    'seo_title_en'     => $data['seo_title_en'],
                    'meta_desc_bn'     => $data['meta_desc_bn'],
                    'meta_desc_en'     => $data['meta_desc_en'],
                ]
            );

            $initialStock = max(0, (int) $request->post('stock_quantity', 0));
            $threshold = max(0, (int) $request->post('low_stock_threshold', 5));

            Database::insert(
                'INSERT INTO inventory (product_id, stock_quantity, reserved_quantity, low_stock_threshold)
                 VALUES (:pid, :qty, 0, :thresh)',
                ['pid' => $productId, 'qty' => $initialStock, 'thresh' => $threshold]
            );

            if ($initialStock > 0) {
                Database::insert(
                    'INSERT INTO inventory_movements (product_id, previous_quantity, quantity_change, new_quantity, reason, admin_id, notes)
                     VALUES (:pid, 0, :chg, :newq, :reason, :aid, :notes)',
                    [
                        'pid'    => $productId,
                        'chg'    => $initialStock,
                        'newq'   => $initialStock,
                        'reason' => 'initial_stock',
                        'aid'    => AdminAuthService::id(),
                        'notes'  => 'Initial stock on product creation',
                    ]
                );
            }

            $this->handleGalleryUploads($productId);
            Database::commit();
        } catch (\Throwable $e) {
            Database::rollBack();
            UploadService::deletePublicFile($coverPath);
            Session::flash('error', $e->getMessage());
            Response::redirect('/admin/products/create');
        }

        Session::flash('success', Lang::get('admin.saved_ok'));
        Response::redirect('/admin/products');
    }

    public function edit(Request $request, array $params = []): void
    {
        $this->requirePermission('manage_catalog');
        $id = (int) ($params['id'] ?? 0);

        $product = Database::fetch(
            'SELECT p.*, COALESCE(i.stock_quantity, 0) AS stock_quantity, COALESCE(i.low_stock_threshold, 5) AS low_stock_threshold
             FROM products p
             LEFT JOIN inventory i ON i.product_id = p.id
             WHERE p.id = :id AND p.deleted_at IS NULL
             LIMIT 1',
            ['id' => $id]
        );

        if ($product === null) {
            Response::abort(404);
            return;
        }

        $categories = Database::fetchAll('SELECT id, name_bn, name_en FROM categories ORDER BY sort_order ASC, id ASC');
        $gallery = Database::fetchAll('SELECT * FROM product_images WHERE product_id = :pid ORDER BY sort_order ASC, id ASC', ['pid' => $id]);

        $this->renderAdmin('admin/products/form', [
            'pageTitle'  => Lang::get('admin.edit_product'),
            'activeNav'  => 'products',
            'product'    => $product,
            'gallery'    => $gallery,
            'categories' => $categories,
        ]);
    }

    public function update(Request $request, array $params = []): void
    {
        $this->requirePermission('manage_catalog');
        $id = (int) ($params['id'] ?? 0);
        $existing = Database::fetch('SELECT * FROM products WHERE id = :id AND deleted_at IS NULL LIMIT 1', ['id' => $id]);

        if ($existing === null) {
            Response::abort(404);
            return;
        }

        $data = $this->extractProductInput($request);
        if ($data['title_bn'] === '' || $data['title_en'] === '' || $data['sku'] === '' || $data['category_id'] <= 0 || $data['regular_price'] <= 0) {
            Session::flash('error', Lang::get('validation.required'));
            Response::redirect('/admin/products/edit/' . $id);
        }

        $slug = $this->uniqueSlug($data['slug'] !== '' ? $data['slug'] : $data['title_en'], $id);
        $coverPath = $existing['cover_image'];
        $newUpload = null;

        if (!empty($_FILES['cover_image']) && $_FILES['cover_image']['error'] !== UPLOAD_ERR_NO_FILE) {
            $upload = UploadService::uploadPublicImage($_FILES['cover_image'], 'products');
            if (!$upload['ok']) {
                Session::flash('error', Lang::get('admin.upload_invalid'));
                Response::redirect('/admin/products/edit/' . $id);
            }
            $newUpload = $upload['path'];
            $coverPath = $newUpload;
        }

        Database::beginTransaction();
        try {
            Database::execute(
                'UPDATE products SET
                    category_id = :category_id, sku = :sku, slug = :slug,
                    title_bn = :title_bn, title_en = :title_en,
                    short_desc_bn = :short_desc_bn, short_desc_en = :short_desc_en,
                    full_desc_bn = :full_desc_bn, full_desc_en = :full_desc_en,
                    cover_image = :cover_image, age_group = :age_group, page_count = :page_count,
                    book_size = :book_size, binding_type = :binding_type, paper_type = :paper_type,
                    printing_style = :printing_style, regular_price = :regular_price, discounted_price = :discounted_price,
                    fulfillment_type = :fulfillment_type, status = :status,
                    is_featured = :is_featured, is_new_arrival = :is_new_arrival,
                    seo_title_bn = :seo_title_bn, seo_title_en = :seo_title_en,
                    meta_desc_bn = :meta_desc_bn, meta_desc_en = :meta_desc_en
                 WHERE id = :id',
                [
                    'category_id'      => $data['category_id'],
                    'sku'              => $data['sku'],
                    'slug'             => $slug,
                    'title_bn'         => $data['title_bn'],
                    'title_en'         => $data['title_en'],
                    'short_desc_bn'    => $data['short_desc_bn'],
                    'short_desc_en'    => $data['short_desc_en'],
                    'full_desc_bn'     => $data['full_desc_bn'],
                    'full_desc_en'     => $data['full_desc_en'],
                    'cover_image'      => $coverPath,
                    'age_group'        => $data['age_group'],
                    'page_count'       => $data['page_count'],
                    'book_size'        => $data['book_size'],
                    'binding_type'     => $data['binding_type'],
                    'paper_type'       => $data['paper_type'],
                    'printing_style'   => $data['printing_style'],
                    'regular_price'    => $data['regular_price'],
                    'discounted_price' => $data['discounted_price'],
                    'fulfillment_type' => $data['fulfillment_type'],
                    'status'           => $data['status'],
                    'is_featured'      => $data['is_featured'],
                    'is_new_arrival'   => $data['is_new_arrival'],
                    'seo_title_bn'     => $data['seo_title_bn'],
                    'seo_title_en'     => $data['seo_title_en'],
                    'meta_desc_bn'     => $data['meta_desc_bn'],
                    'meta_desc_en'     => $data['meta_desc_en'],
                    'id'               => $id,
                ]
            );

            $threshold = max(0, (int) $request->post('low_stock_threshold', 5));
            Database::execute(
                'UPDATE inventory SET low_stock_threshold = :thresh WHERE product_id = :pid',
                ['thresh' => $threshold, 'pid' => $id]
            );

            $this->handleGalleryUploads($id);
            Database::commit();

            if ($newUpload !== null && !empty($existing['cover_image'])) {
                UploadService::deletePublicFile($existing['cover_image']);
            }
        } catch (\Throwable $e) {
            Database::rollBack();
            UploadService::deletePublicFile($newUpload);
            Session::flash('error', $e->getMessage());
            Response::redirect('/admin/products/edit/' . $id);
        }

        Session::flash('success', Lang::get('admin.saved_ok'));
        Response::redirect('/admin/products/edit/' . $id);
    }

    public function deleteImage(Request $request, array $params = []): void
    {
        $this->requirePermission('manage_catalog');
        $imageId = (int) ($params['imageId'] ?? 0);
        $img = Database::fetch('SELECT * FROM product_images WHERE id = :id LIMIT 1', ['id' => $imageId]);
        if ($img !== null) {
            Database::execute('DELETE FROM product_images WHERE id = :id', ['id' => $imageId]);
            UploadService::deletePublicFile($img['image_path']);
            Session::flash('success', Lang::get('admin.deleted_ok'));
            Response::redirect('/admin/products/edit/' . (int) $img['product_id']);
        }
        Response::redirect('/admin/products');
    }

    public function delete(Request $request, array $params = []): void
    {
        $this->requirePermission('manage_catalog');
        $id = (int) ($params['id'] ?? 0);
        Database::execute(
            "UPDATE products SET status = 'archived', deleted_at = NOW() WHERE id = :id",
            ['id' => $id]
        );
        Session::flash('success', Lang::get('admin.deleted_ok'));
        Response::redirect('/admin/products');
    }

    private function extractProductInput(Request $request): array
    {
        $discRaw = trim((string) $request->post('discounted_price', ''));
        $disc = ($discRaw !== '' && is_numeric($discRaw) && (float) $discRaw > 0) ? round((float) $discRaw, 2) : null;

        return [
            'category_id'      => (int) $request->post('category_id', 0),
            'sku'              => strtoupper(trim((string) $request->post('sku', ''))),
            'slug'             => trim((string) $request->post('slug', '')),
            'title_bn'         => trim((string) $request->post('title_bn', '')),
            'title_en'         => trim((string) $request->post('title_en', '')),
            'short_desc_bn'    => trim((string) $request->post('short_desc_bn', '')),
            'short_desc_en'    => trim((string) $request->post('short_desc_en', '')),
            'full_desc_bn'     => trim((string) $request->post('full_desc_bn', '')),
            'full_desc_en'     => trim((string) $request->post('full_desc_en', '')),
            'age_group'        => trim((string) $request->post('age_group', '3-5')),
            'page_count'       => max(4, (int) $request->post('page_count', 32)),
            'book_size'        => trim((string) $request->post('book_size', 'A4 (8.27 x 11.69 in)')),
            'binding_type'     => trim((string) $request->post('binding_type', 'Saddle Stitch')),
            'paper_type'       => trim((string) $request->post('paper_type', '160 GSM Offset')),
            'printing_style'   => $request->post('printing_style', 'single_sided') === 'double_sided' ? 'double_sided' : 'single_sided',
            'regular_price'    => round((float) $request->post('regular_price', 0), 2),
            'discounted_price' => $disc,
            'fulfillment_type' => $request->post('fulfillment_type', 'own_stock') === 'pod' ? 'pod' : 'own_stock',
            'status'           => in_array($request->post('status', 'draft'), ['draft', 'published', 'archived'], true) ? (string) $request->post('status') : 'draft',
            'is_featured'      => $request->post('is_featured') ? 1 : 0,
            'is_new_arrival'   => $request->post('is_new_arrival') ? 1 : 0,
            'seo_title_bn'     => trim((string) $request->post('seo_title_bn', '')) ?: null,
            'seo_title_en'     => trim((string) $request->post('seo_title_en', '')) ?: null,
            'meta_desc_bn'     => trim((string) $request->post('meta_desc_bn', '')) ?: null,
            'meta_desc_en'     => trim((string) $request->post('meta_desc_en', '')) ?: null,
        ];
    }

    private function handleGalleryUploads(int $productId): void
    {
        if (empty($_FILES['preview_images']) || !is_array($_FILES['preview_images']['name'])) {
            return;
        }
        $count = count($_FILES['preview_images']['name']);
        for ($i = 0; $i < $count; $i++) {
            if ($_FILES['preview_images']['error'][$i] === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            $single = [
                'name'     => $_FILES['preview_images']['name'][$i],
                'type'     => $_FILES['preview_images']['type'][$i],
                'tmp_name' => $_FILES['preview_images']['tmp_name'][$i],
                'error'    => $_FILES['preview_images']['error'][$i],
                'size'     => $_FILES['preview_images']['size'][$i],
            ];
            $upload = UploadService::uploadPublicImage($single, 'products/gallery');
            if ($upload['ok']) {
                Database::insert(
                    'INSERT INTO product_images (product_id, image_path, sort_order) VALUES (:pid, :path, :ord)',
                    ['pid' => $productId, 'path' => $upload['path'], 'ord' => $i]
                );
            }
        }
    }

    private function uniqueSlug(string $raw, ?int $ignoreId = null): string
    {
        $base = strtolower(trim((string) preg_replace('/[^a-zA-Z0-9]+/', '-', $raw), '-'));
        if ($base === '') {
            $base = 'book-' . bin2hex(random_bytes(3));
        }

        $slug = $base;
        $counter = 1;
        while (true) {
            $sql = $ignoreId !== null
                ? 'SELECT COUNT(*) FROM products WHERE slug = :slug AND id <> :id'
                : 'SELECT COUNT(*) FROM products WHERE slug = :slug';
            $params = $ignoreId !== null ? ['slug' => $slug, 'id' => $ignoreId] : ['slug' => $slug];
            if ((int) Database::fetchColumn($sql, $params) === 0) {
                return $slug;
            }
            $slug = $base . '-' . $counter++;
        }
    }
}
