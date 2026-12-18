<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/**
 * Category Model
 */
final class Category
{
    public static function allActiveWithCounts(): array
    {
        return Database::fetchAll(
            'SELECT c.id, c.slug, c.name_bn, c.name_en, c.description_bn, c.description_en,
                    c.image_path, c.sort_order,
                    COUNT(p.id) AS product_count
             FROM categories c
             LEFT JOIN products p
               ON p.category_id = c.id
              AND p.status = :status
              AND p.deleted_at IS NULL
             WHERE c.is_active = 1
             GROUP BY c.id
             ORDER BY c.sort_order ASC, c.id ASC',
            ['status' => 'published']
        );
    }

    public static function findActiveBySlug(string $slug): ?array
    {
        return Database::fetch(
            'SELECT id, slug, name_bn, name_en, description_bn, description_en, image_path
             FROM categories
             WHERE slug = :slug AND is_active = 1
             LIMIT 1',
            ['slug' => $slug]
        );
    }
}
