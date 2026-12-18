<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/**
 * Customer Review Model
 */
final class Review
{
    public static function featured(int $limit = 6): array
    {
        return Database::fetchAll(
            'SELECT r.id, r.reviewer_name, r.reviewer_location, r.rating, r.review_bn, r.review_en,
                    p.title_bn AS product_title_bn, p.title_en AS product_title_en, p.slug AS product_slug
             FROM customer_reviews r
             LEFT JOIN products p ON p.id = r.product_id
             WHERE r.is_approved = 1 AND r.is_featured = 1
             ORDER BY r.id DESC
             LIMIT ' . max(1, $limit)
        );
    }
}
