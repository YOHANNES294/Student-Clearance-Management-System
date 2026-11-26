<?php

namespace App\Helpers;

class Request
{
    private array $get;
    private array $post;
    private array $files;
    private array $server;
    private ?array $jsonBody = null;

    public function __construct()
    {
        $this->get = $_GET ?? [];
        $this->post = $_POST ?? [];
        $this->files = $_FILES ?? [];
        $this->server = $_SERVER ?? [];
    }

    public static function createFromGlobals(): self
    {
        return new self();
    }

    public function getMethod(): string
    {
        $method = $this->server['REQUEST_METHOD'] ?? 'GET';
        if ($method === 'POST' && isset($this->post['_method'])) {
            $method = strtoupper($this->post['_method']);
        }
        return strtoupper($method);
    }

    public function getPath(): string
    {
        $uri = $this->server['REQUEST_URI'] ?? '/';
        $path = parse_url($uri, PHP_URL_PATH) ?? '/';

        // Strip subdirectories only if hosted under actual subdirectory e.g. /SCMSAG/public/
        $scriptName = $this->server['SCRIPT_NAME'] ?? '';
        if (str_ends_with($scriptName, '.php')) {
            $baseDir = str_replace('\\', '/', dirname($scriptName));
            if ($baseDir !== '' && $baseDir !== '/' && $baseDir !== '.') {
                if (str_starts_with($path, $baseDir . '/')) {
                    $path = substr($path, strlen($baseDir));
                } elseif ($path === $baseDir) {
                    $path = '/';
                }
            }
        }

        return '/' . ltrim($path, '/');
    }

    public function input(?string $key = null, $default = null)
    {
        $data = array_merge($this->get, $this->post, $this->getJsonBody());
        if ($key === null) {
            return $data;
        }
        return $data[$key] ?? $default;
    }

    public function file(string $key): ?array
    {
        return $this->files[$key] ?? null;
    }

    public function getJsonBody(): array
    {
        if ($this->jsonBody !== null) {
            return $this->jsonBody;
        }

        $contentType = $this->server['CONTENT_TYPE'] ?? '';
        if (str_contains($contentType, 'application/json')) {
            $raw = file_get_contents('php://input');
            $decoded = json_decode($raw, true);
            $this->jsonBody = is_array($decoded) ? $decoded : [];
        } else {
            $this->jsonBody = [];
        }

        return $this->jsonBody;
    }

    public function ip(): string
    {
        return $this->server['REMOTE_ADDR'] ?? '127.0.0.1';
    }

    public function userAgent(): string
    {
        return $this->server['HTTP_USER_AGENT'] ?? 'Unknown';
    }

    public function isAjax(): bool
    {
        return (isset($this->server['HTTP_X_REQUESTED_WITH']) &&
            strtolower($this->server['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') ||
            str_contains($this->server['HTTP_ACCEPT'] ?? '', 'application/json');
    }
}
