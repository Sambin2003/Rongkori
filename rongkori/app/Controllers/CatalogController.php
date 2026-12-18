<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Lang;
use App\Core\Request;
use App\Core\Response;
use App\Models\Category;
use App\Models\Product;

/**
 * Storefront Catalog, Category Filter, Search, and Product Detail Controller
 */
final class CatalogController extends BaseController
{
    public function index(Request $request, array $params = []): void
    {
        $this->renderCatalog($request, null);
    }

    public function category(Request $request, array $params = []): void
    {
        $slug = trim((string) ($params['slug'] ?? ''));
        $category = Category::findActiveBySlug($slug);
        if ($category === null) {
            Response::abort(404);
            return;
        }

        $this->renderCatalog($request, $category);
    }

    public function show(Request $request, array $params = []): void
    {
        $slug = trim((string) ($params['slug'] ?? ''));
        $product = Product::findPublishedBySlug($slug);

        if ($product === null) {
            Response::abort(404);
            return;
        }

        $gallery = Product::galleryImages((int) $product['id']);
        $related = Product::related((int) $product['category_id'], (int) $product['id'], 4);
        $availableStock = Product::availableStock($product);
        $effectivePrice = Product::effectivePrice($product);

        $seoTitle = Lang::isBn()
            ? ($product['seo_title_bn'] ?: $product['title_bn'])
            : ($product['seo_title_en'] ?: $product['title_en']);
        $metaDesc = Lang::isBn()
            ? ($product['meta_desc_bn'] ?: $product['short_desc_bn'])
            : ($product['meta_desc_en'] ?: $product['short_desc_en']);

        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $ogImage = !empty($product['cover_image']) ? $scheme . '://' . $host . url($product['cover_image']) : '';
        $inStock = ($product['fulfillment_type'] === 'pod') || $availableStock > 0;

        $structuredData = [
            '@context'    => 'https://schema.org',
            '@type'       => 'Product',
            'name'        => $seoTitle,
            'description' => (string) $metaDesc,
            'sku'         => (string) $product['sku'],
            'brand'       => ['@type' => 'Brand', 'name' => 'RONGKORI'],
            'offers'      => [
                '@type'         => 'Offer',
                'priceCurrency' => 'BDT',
                'price'         => number_format($effectivePrice, 2, '.', ''),
                'availability'  => $inStock ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
                'url'           => $scheme . '://' . $host . url('/product/' . $product['slug']),
            ],
        ];
        if ($ogImage !== '') {
            $structuredData['image'] = $ogImage;
        }

        $this->render('catalog/show', [
            'pageTitle'       => $seoTitle,
            'metaDescription' => $metaDesc,
            'ogType'          => 'product',
            'ogImage'         => $ogImage,
            'structuredData'  => $structuredData,
            'product'         => $product,
            'gallery'         => $gallery,
            'relatedBooks'    => $related,
            'availableStock'  => $availableStock,
            'effectivePrice'  => $effectivePrice,
        ]);
    }

    private function renderCatalog(Request $request, ?array $activeCategory): void
    {
        $filters = [
            'q'             => trim((string) $request->query('q', '')),
            'category_slug' => $activeCategory !== null
                ? (string) $activeCategory['slug']
                : trim((string) $request->query('category', '')),
            'age_group'     => trim((string) $request->query('age', '')),
            'min_price'     => trim((string) $request->query('min_price', '')),
            'max_price'     => trim((string) $request->query('max_price', '')),
            'sort'          => trim((string) $request->query('sort', 'newest')),
        ];

        $page = max(1, (int) $request->query('page', 1));
        $catalog = Product::paginateCatalog($filters, $page, 12);
        $categories = Category::allActiveWithCounts();

        $pageTitle = $activeCategory !== null
            ? localized($activeCategory, 'name')
            : Lang::get('shop.title');

        $this->render('catalog/index', [
            'pageTitle'      => $pageTitle,
            'activeCategory' => $activeCategory,
            'categories'     => $categories,
            'filters'        => $filters,
            'catalog'        => $catalog,
        ]);
    }
}
