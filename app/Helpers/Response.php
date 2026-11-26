<?php

namespace App\Helpers;

class Response
{
    public static function view(string $viewPath, array $data = []): void
    {
        // Extract data for view template
        extract($data, EXTR_SKIP);

        $viewFile = RESOURCES_PATH . '/views/' . str_replace('.', '/', $viewPath) . '.php';
        if (!file_exists($viewFile)) {
            self::abort(500, "View [{$viewPath}] not found at {$viewFile}");
        }

        // Buffer view content
        ob_start();
        require $viewFile;
        $content = ob_get_clean();

        // If a layout is requested, wrap content in layout
        if (isset($layout) && $layout !== false) {
            $layoutFile = RESOURCES_PATH . '/views/layouts/' . $layout . '.php';
            if (file_exists($layoutFile)) {
                require $layoutFile;
                return;
            }
        }

        echo $content;
    }

    public static function json(array $data, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        exit;
    }

    public static function redirect(string $url, ?string $flashType = null, ?string $flashMessage = null): void
    {
        if ($flashType !== null && $flashMessage !== null) {
            Session::flash($flashType, $flashMessage);
        }

        header("Location: {$url}");
        exit;
    }

    public static function streamFile(string $filePath, string $mimeType, bool $asDownload = false, ?string $downloadName = null): void
    {
        if (!file_exists($filePath)) {
            self::abort(404, "Requested file not found.");
        }

        header('Content-Type: ' . $mimeType);
        header('Content-Length: ' . filesize($filePath));
        header('Cache-Control: private, max-age=3600');

        $disposition = $asDownload ? 'attachment' : 'inline';
        $filename = $downloadName ?: basename($filePath);
        header("Content-Disposition: {$disposition}; filename=\"{$filename}\"");

        readfile($filePath);
        exit;
    }

    public static function abort(int $statusCode, string $message = ''): void
    {
        http_response_code($statusCode);

        $errorView = RESOURCES_PATH . "/views/errors/{$statusCode}.php";
        if (file_exists($errorView)) {
            extract(['message' => $message]);
            require $errorView;
        } else {
            echo "<h1>HTTP Error {$statusCode}</h1>";
            if (!empty($message)) {
                echo "<p>" . htmlspecialchars($message, ENT_QUOTES, 'UTF-8') . "</p>";
            }
        }
        exit;
    }
}
