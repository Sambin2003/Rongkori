<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/**
 * Editable Static CMS Pages Model (About, Contact, FAQ, Policies)
 */
final class StaticPage
{
    public static function findPublishedBySlug(string $slug): ?array
    {
        return Database::fetch(
            'SELECT id, slug, title_bn, title_en, content_bn, content_en, meta_desc_bn, meta_desc_en, updated_at
             FROM static_pages
             WHERE slug = :slug AND is_published = 1
             LIMIT 1',
            ['slug' => $slug]
        );
    }
}
