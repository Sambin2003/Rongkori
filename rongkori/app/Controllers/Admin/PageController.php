<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Database;
use App\Core\Lang;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;

/**
 * Admin Static CMS Pages Editor Controller (About, Contact, FAQ, Policies)
 */
final class PageController extends AdminBaseController
{
    public function index(Request $request, array $params = []): void
    {
        $this->requirePermission('manage_all');
        $pages = Database::fetchAll('SELECT id, slug, title_bn, title_en, is_published, updated_at FROM static_pages ORDER BY id ASC');

        $this->renderAdmin('admin/pages/index', [
            'pageTitle' => Lang::get('admin.pages'),
            'activeNav' => 'pages',
            'pages'     => $pages,
        ]);
    }

    public function edit(Request $request, array $params = []): void
    {
        $this->requirePermission('manage_all');
        $id = (int) ($params['id'] ?? 0);
        $page = Database::fetch('SELECT * FROM static_pages WHERE id = :id LIMIT 1', ['id' => $id]);

        if ($page === null) {
            Response::abort(404);
            return;
        }

        $this->renderAdmin('admin/pages/form', [
            'pageTitle' => Lang::get('admin.edit') . ' — ' . localized($page, 'title'),
            'activeNav' => 'pages',
            'page'      => $page,
        ]);
    }

    public function update(Request $request, array $params = []): void
    {
        $this->requirePermission('manage_all');
        $id = (int) ($params['id'] ?? 0);
        $page = Database::fetch('SELECT id FROM static_pages WHERE id = :id LIMIT 1', ['id' => $id]);
        if ($page === null) {
            Response::abort(404);
            return;
        }

        $titleBn = trim((string) $request->post('title_bn', ''));
        $titleEn = trim((string) $request->post('title_en', ''));
        $contentBn = $this->sanitizeHtml((string) $request->post('content_bn', ''));
        $contentEn = $this->sanitizeHtml((string) $request->post('content_en', ''));

        if ($titleBn === '' || $titleEn === '') {
            Session::flash('error', Lang::get('validation.required'));
            Response::redirect('/admin/pages/edit/' . $id);
        }

        Database::execute(
            'UPDATE static_pages
             SET title_bn = :title_bn, title_en = :title_en,
                 content_bn = :content_bn, content_en = :content_en,
                 meta_desc_bn = :meta_bn, meta_desc_en = :meta_en,
                 is_published = :pub
             WHERE id = :id',
            [
                'title_bn'   => $titleBn,
                'title_en'   => $titleEn,
                'content_bn' => $contentBn,
                'content_en' => $contentEn,
                'meta_bn'    => trim((string) $request->post('meta_desc_bn', '')) ?: null,
                'meta_en'    => trim((string) $request->post('meta_desc_en', '')) ?: null,
                'pub'        => $request->post('is_published') ? 1 : 0,
                'id'         => $id,
            ]
        );

        Session::flash('success', Lang::get('admin.saved_ok'));
        Response::redirect('/admin/pages');
    }

    private function sanitizeHtml(string $html): string
    {
        $clean = strip_tags($html, '<p><br><strong><em><b><i><u><ul><ol><li><h2><h3><h4><a><blockquote>');
        $clean = (string) preg_replace('/\son\w+\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $clean);
        $clean = (string) preg_replace('/href\s*=\s*["\']\s*javascript:[^"\']*["\']/i', 'href="#"', $clean);
        return trim($clean);
    }
}
