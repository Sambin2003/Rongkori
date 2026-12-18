<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;
use App\Core\Lang;
use App\Core\Request;
use App\Core\Response;
use App\Models\Category;
use App\Models\Product;
use App\Models\Review;

/**
 * Storefront Homepage & Language Switcher Controller
 */
final class HomeController extends BaseController
{
    public function index(Request $request, array $params = []): void
    {
        $dbConnected = Database::isConnected();
        $categories = [];
        $featuredBooks = [];
        $newArrivals = [];
        $popularBooks = [];
        $ageCounts = [];
        $reviews = [];

        if ($dbConnected) {
            try {
                $categories = Category::allActiveWithCounts();
                $featuredBooks = Product::featured(4);
                $newArrivals = Product::newArrivals(4);
                $popularBooks = Product::popular(4);
                $reviews = Review::featured(3);

                foreach (Product::ageGroupCounts() as $row) {
                    $ageCounts[(string) $row['age_group']] = (int) $row['book_count'];
                }
            } catch (\Throwable) {
                $dbConnected = false;
            }
        }

        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $storeSchema = [
            '@context'    => 'https://schema.org',
            '@type'       => 'BookStore',
            'name'        => 'RONGKORI',
            'description' => Lang::isBn() ? setting('tagline_bn') : setting('tagline_en'),
            'url'         => $scheme . '://' . $host . url('/'),
            'telephone'   => setting('contact_phone', ''),
            'email'       => setting('contact_email', ''),
        ];

        $this->render('home/index', [
            'pageTitle'      => Lang::isBn() ? 'হোম' : 'Home',
            'structuredData' => $storeSchema,
            'dbConnected'    => $dbConnected,
            'categories'     => $categories,
            'featuredBooks'  => $featuredBooks,
            'newArrivals'    => $newArrivals,
            'popularBooks'   => $popularBooks,
            'ageCounts'      => $ageCounts,
            'reviews'        => $reviews,
        ]);
    }

    public function switchLanguage(Request $request, array $params = []): void
    {
        $lang = (string) ($params['lang'] ?? 'bn');
        if (in_array($lang, ['bn', 'en'], true)) {
            Lang::switchTo($lang);
        }

        $referer = (string) ($_SERVER['HTTP_REFERER'] ?? '');
        $currentHost = (string) ($_SERVER['HTTP_HOST'] ?? '');
        if ($referer !== '' && $currentHost !== '') {
            $parsed = parse_url($referer);
            $refHost = ($parsed['host'] ?? '') . (isset($parsed['port']) ? ':' . $parsed['port'] : '');
            if ($refHost !== '' && hash_equals(strtolower($currentHost), strtolower($refHost))) {
                $path = ($parsed['path'] ?? '/') . (isset($parsed['query']) ? '?' . $parsed['query'] : '');
                Response::redirect($path);
            }
        }

        Response::redirect('/');
    }
}
