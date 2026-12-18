<?php
declare(strict_types=1);

namespace App\Core;

use RuntimeException;

/**
 * HTTP Response helper for Views, JSON, Redirects, and Error pages.
 */
final class Response
{
    public static function view(string $view, array $data = [], ?string $layout = 'layouts/main', int $statusCode = 200): void
    {
        http_response_code($statusCode);

        $viewFile = BASE_PATH . '/resources/views/' . ltrim($view, '/') . '.php';
        if (!is_file($viewFile)) {
            throw new RuntimeException("View file not found: {$view}");
        }

        extract($data, EXTR_SKIP);

        ob_start();
        require $viewFile;
        $content = (string) ob_get_clean();

        if ($layout !== null) {
            $layoutFile = BASE_PATH . '/resources/views/' . ltrim($layout, '/') . '.php';
            if (!is_file($layoutFile)) {
                throw new RuntimeException("Layout file not found: {$layout}");
            }
            require $layoutFile;
            return;
        }

        echo $content;
    }

    public static function json(array $payload, int $statusCode = 200): void
    {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    public static function redirect(string $path, int $statusCode = 302): never
    {
        $target = preg_match('#^https?://#i', $path) ? $path : url($path);
        header('Location: ' . $target, true, $statusCode);
        exit;
    }

    public static function abort(int $statusCode = 404, string $message = ''): void
    {
        http_response_code($statusCode);
        $errorView = BASE_PATH . '/resources/views/errors/' . $statusCode . '.php';
        if (!is_file($errorView)) {
            $errorView = BASE_PATH . '/resources/views/errors/500.php';
        }

        $data = [
            'pageTitle'   => $statusCode === 404 ? Lang::get('errors.404_title') : Lang::get('errors.500_title'),
            'message'     => $message,
            'currentLang' => Lang::current(),
            'settings'    => [],
        ];

        try {
            $data['settings'] = \App\Services\SettingsService::all();
        } catch (\Throwable) {
            // Safe fallback during DB outage
        }

        self::view('errors/' . (is_file(BASE_PATH . '/resources/views/errors/' . $statusCode . '.php') ? $statusCode : 500), $data, 'layouts/main', $statusCode);
    }
}
