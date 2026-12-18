<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;
use App\Core\Request;

/**
 * Dynamic XML Sitemap & robots.txt SEO Controller
 */
final class SeoController extends BaseController
{
    public function robots(Request $request, array $params = []): void
    {
        header('Content-Type: text/plain; charset=utf-8');
        $sitemapUrl = $this->absoluteUrl('/sitemap.xml');

        echo "User-agent: *\n";
        echo "Allow: /\n";
        echo "Disallow: /admin\n";
        echo "Disallow: /checkout\n";
        echo "Disallow: /cart\n";
        echo "Disallow: /order-confirmation\n";
        echo "Sitemap: {$sitemapUrl}\n";
        exit;
    }

    public function sitemap(Request $request, array $params = []): void
    {
        header('Content-Type: application/xml; charset=utf-8');

        $urls = [
            ['loc' => $this->absoluteUrl('/'), 'priority' => '1.0', 'changefreq' => 'daily', 'lastmod' => date('Y-m-d')],
            ['loc' => $this->absoluteUrl('/shop'), 'priority' => '0.9', 'changefreq' => 'daily', 'lastmod' => date('Y-m-d')],
            ['loc' => $this->absoluteUrl('/track-order'), 'priority' => '0.5', 'changefreq' => 'monthly', 'lastmod' => date('Y-m-d')],
        ];

        if (Database::isConnected()) {
            $categories = Database::fetchAll('SELECT slug, updated_at FROM categories WHERE is_active = 1 ORDER BY sort_order ASC');
            foreach ($categories as $cat) {
                $urls[] = [
                    'loc'        => $this->absoluteUrl('/category/' . $cat['slug']),
                    'priority'   => '0.8',
                    'changefreq' => 'weekly',
                    'lastmod'    => substr((string) $cat['updated_at'], 0, 10),
                ];
            }

            $products = Database::fetchAll(
                "SELECT slug, updated_at FROM products WHERE status = 'published' AND deleted_at IS NULL ORDER BY updated_at DESC"
            );
            foreach ($products as $p) {
                $urls[] = [
                    'loc'        => $this->absoluteUrl('/product/' . $p['slug']),
                    'priority'   => '0.85',
                    'changefreq' => 'weekly',
                    'lastmod'    => substr((string) $p['updated_at'], 0, 10),
                ];
            }

            $pages = Database::fetchAll('SELECT slug, updated_at FROM static_pages WHERE is_published = 1');
            foreach ($pages as $pg) {
                $urls[] = [
                    'loc'        => $this->absoluteUrl('/page/' . $pg['slug']),
                    'priority'   => '0.6',
                    'changefreq' => 'monthly',
                    'lastmod'    => substr((string) $pg['updated_at'], 0, 10),
                ];
            }
        }

        echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        foreach ($urls as $u) {
            echo "  <url>\n";
            echo '    <loc>' . htmlspecialchars($u['loc'], ENT_XML1 | ENT_QUOTES, 'UTF-8') . "</loc>\n";
            if (!empty($u['lastmod'])) {
                echo '    <lastmod>' . htmlspecialchars($u['lastmod'], ENT_XML1 | ENT_QUOTES, 'UTF-8') . "</lastmod>\n";
            }
            echo '    <changefreq>' . htmlspecialchars($u['changefreq'], ENT_XML1 | ENT_QUOTES, 'UTF-8') . "</changefreq>\n";
            echo '    <priority>' . htmlspecialchars($u['priority'], ENT_XML1 | ENT_QUOTES, 'UTF-8') . "</priority>\n";
            echo "  </url>\n";
        }
        echo "</urlset>\n";
        exit;
    }

    private function absoluteUrl(string $path): string
    {
        $configured = rtrim((string) config('app.url', ''), '/');
        if ($configured !== '' && !str_contains($configured, 'localhost')) {
            return $configured . $path;
        }
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        return $scheme . '://' . $host . url($path);
    }
}
