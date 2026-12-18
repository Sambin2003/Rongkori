<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/**
 * Product Model — Strictly physical printed coloring books.
 */
final class Product
{
    public static function featured(int $limit = 8): array
    {
        return Database::fetchAll(
            'SELECT p.*, c.slug AS category_slug, c.name_bn AS category_name_bn, c.name_en AS category_name_en,
                    COALESCE(i.stock_quantity, 0) AS stock_quantity,
                    COALESCE(i.reserved_quantity, 0) AS reserved_quantity
             FROM products p
             INNER JOIN categories c ON c.id = p.category_id AND c.is_active = 1
             LEFT JOIN inventory i ON i.product_id = p.id
             WHERE p.status = :status AND p.deleted_at IS NULL AND p.is_featured = 1
             ORDER BY p.sales_count DESC, p.id DESC
             LIMIT ' . max(1, $limit),
            ['status' => 'published']
        );
    }

    public static function newArrivals(int $limit = 4): array
    {
        return Database::fetchAll(
            'SELECT p.*, c.slug AS category_slug, c.name_bn AS category_name_bn, c.name_en AS category_name_en,
                    COALESCE(i.stock_quantity, 0) AS stock_quantity,
                    COALESCE(i.reserved_quantity, 0) AS reserved_quantity
             FROM products p
             INNER JOIN categories c ON c.id = p.category_id AND c.is_active = 1
             LEFT JOIN inventory i ON i.product_id = p.id
             WHERE p.status = :status AND p.deleted_at IS NULL AND p.is_new_arrival = 1
             ORDER BY p.created_at DESC, p.id DESC
             LIMIT ' . max(1, $limit),
            ['status' => 'published']
        );
    }

    public static function popular(int $limit = 4): array
    {
        return Database::fetchAll(
            'SELECT p.*, c.slug AS category_slug, c.name_bn AS category_name_bn, c.name_en AS category_name_en,
                    COALESCE(i.stock_quantity, 0) AS stock_quantity,
                    COALESCE(i.reserved_quantity, 0) AS reserved_quantity
             FROM products p
             INNER JOIN categories c ON c.id = p.category_id AND c.is_active = 1
             LEFT JOIN inventory i ON i.product_id = p.id
             WHERE p.status = :status AND p.deleted_at IS NULL
             ORDER BY p.sales_count DESC, p.id DESC
             LIMIT ' . max(1, $limit),
            ['status' => 'published']
        );
    }

    public static function ageGroupCounts(): array
    {
        return Database::fetchAll(
            'SELECT age_group, COUNT(*) AS book_count
             FROM products
             WHERE status = :status AND deleted_at IS NULL
             GROUP BY age_group',
            ['status' => 'published']
        );
    }

    public static function paginateCatalog(array $filters, int $page = 1, int $perPage = 12): array
    {
        $where = ['p.status = :status', 'p.deleted_at IS NULL', 'c.is_active = 1'];
        $params = ['status' => 'published'];

        if (!empty($filters['q'])) {
            $where[] = '(p.title_bn LIKE :q1 OR p.title_en LIKE :q2 OR p.short_desc_bn LIKE :q3 OR p.short_desc_en LIKE :q4 OR p.sku LIKE :q5)';
            $like = '%' . $filters['q'] . '%';
            $params['q1'] = $like;
            $params['q2'] = $like;
            $params['q3'] = $like;
            $params['q4'] = $like;
            $params['q5'] = $like;
        }

        if (!empty($filters['category_slug'])) {
            $where[] = 'c.slug = :category_slug';
            $params['category_slug'] = $filters['category_slug'];
        }

        if (!empty($filters['age_group'])) {
            $where[] = 'p.age_group = :age_group';
            $params['age_group'] = $filters['age_group'];
        }

        if (isset($filters['min_price']) && $filters['min_price'] !== '' && is_numeric($filters['min_price'])) {
            $where[] = 'COALESCE(p.discounted_price, p.regular_price) >= :min_price';
            $params['min_price'] = (float) $filters['min_price'];
        }

        if (isset($filters['max_price']) && $filters['max_price'] !== '' && is_numeric($filters['max_price'])) {
            $where[] = 'COALESCE(p.discounted_price, p.regular_price) <= :max_price';
            $params['max_price'] = (float) $filters['max_price'];
        }

        $whereSql = implode(' AND ', $where);

        $orderSql = match ($filters['sort'] ?? 'newest') {
            'price_asc'  => 'COALESCE(p.discounted_price, p.regular_price) ASC, p.id DESC',
            'price_desc' => 'COALESCE(p.discounted_price, p.regular_price) DESC, p.id DESC',
            'popular'    => 'p.sales_count DESC, p.id DESC',
            default      => 'p.created_at DESC, p.id DESC',
        };

        $total = (int) Database::fetchColumn(
            "SELECT COUNT(*)
             FROM products p
             INNER JOIN categories c ON c.id = p.category_id
             WHERE {$whereSql}",
            $params
        );

        $totalPages = max(1, (int) ceil($total / $perPage));
        $page = max(1, min($page, $totalPages));
        $offset = ($page - 1) * $perPage;

        $items = Database::fetchAll(
            "SELECT p.*, c.slug AS category_slug, c.name_bn AS category_name_bn, c.name_en AS category_name_en,
                    COALESCE(i.stock_quantity, 0) AS stock_quantity,
                    COALESCE(i.reserved_quantity, 0) AS reserved_quantity
             FROM products p
             INNER JOIN categories c ON c.id = p.category_id
             LEFT JOIN inventory i ON i.product_id = p.id
             WHERE {$whereSql}
             ORDER BY {$orderSql}
             LIMIT {$perPage} OFFSET {$offset}",
            $params
        );

        return [
            'items'       => $items,
            'total'       => $total,
            'page'        => $page,
            'per_page'    => $perPage,
            'total_pages' => $totalPages,
        ];
    }

    public static function findPublishedBySlug(string $slug): ?array
    {
        return Database::fetch(
            'SELECT p.*, c.slug AS category_slug, c.name_bn AS category_name_bn, c.name_en AS category_name_en,
                    COALESCE(i.stock_quantity, 0) AS stock_quantity,
                    COALESCE(i.reserved_quantity, 0) AS reserved_quantity
             FROM products p
             INNER JOIN categories c ON c.id = p.category_id AND c.is_active = 1
             LEFT JOIN inventory i ON i.product_id = p.id
             WHERE p.slug = :slug AND p.status = :status AND p.deleted_at IS NULL
             LIMIT 1',
            ['slug' => $slug, 'status' => 'published']
        );
    }

    public static function galleryImages(int $productId): array
    {
        return Database::fetchAll(
            'SELECT id, image_path, alt_text_bn, alt_text_en
             FROM product_images
             WHERE product_id = :product_id
             ORDER BY sort_order ASC, id ASC',
            ['product_id' => $productId]
        );
    }

    public static function related(int $categoryId, int $excludeProductId, int $limit = 4): array
    {
        return Database::fetchAll(
            'SELECT p.*, c.slug AS category_slug, c.name_bn AS category_name_bn, c.name_en AS category_name_en,
                    COALESCE(i.stock_quantity, 0) AS stock_quantity,
                    COALESCE(i.reserved_quantity, 0) AS reserved_quantity
             FROM products p
             INNER JOIN categories c ON c.id = p.category_id AND c.is_active = 1
             LEFT JOIN inventory i ON i.product_id = p.id
             WHERE p.category_id = :category_id
               AND p.id <> :exclude_id
               AND p.status = :status
               AND p.deleted_at IS NULL
             ORDER BY p.is_featured DESC, p.sales_count DESC
             LIMIT ' . max(1, $limit),
            [
                'category_id' => $categoryId,
                'exclude_id'  => $excludeProductId,
                'status'      => 'published',
            ]
        );
    }

    public static function findPublishedByIds(array $ids): array
    {
        $cleanIds = array_values(array_unique(array_filter(array_map('intval', $ids), static fn($id) => $id > 0)));
        if ($cleanIds === []) {
            return [];
        }

        $placeholders = [];
        $params = ['status' => 'published'];
        foreach ($cleanIds as $idx => $id) {
            $key = 'id_' . $idx;
            $placeholders[] = ':' . $key;
            $params[$key] = $id;
        }

        $inClause = implode(', ', $placeholders);
        $rows = Database::fetchAll(
            "SELECT p.*, COALESCE(i.stock_quantity, 0) AS stock_quantity,
                    COALESCE(i.reserved_quantity, 0) AS reserved_quantity
             FROM products p
             LEFT JOIN inventory i ON i.product_id = p.id
             WHERE p.id IN ({$inClause}) AND p.status = :status AND p.deleted_at IS NULL",
            $params
        );

        $indexed = [];
        foreach ($rows as $row) {
            $indexed[(int) $row['id']] = $row;
        }
        return $indexed;
    }

    public static function effectivePrice(array $product): float
    {
        $reg = (float) ($product['regular_price'] ?? 0);
        $disc = isset($product['discounted_price']) && $product['discounted_price'] !== null
            ? (float) $product['discounted_price']
            : null;
        if ($disc !== null && $disc > 0 && $disc < $reg) {
            return $disc;
        }
        return $reg;
    }

    public static function availableStock(array $product): int
    {
        if (($product['fulfillment_type'] ?? 'own_stock') === 'pod') {
            return 999; // POD books are printed to order
        }
        $stock = (int) ($product['stock_quantity'] ?? 0);
        $reserved = (int) ($product['reserved_quantity'] ?? 0);
        return max(0, $stock - $reserved);
    }
}
