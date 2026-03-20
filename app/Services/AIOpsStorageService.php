<?php

namespace App\Services;

class AIOpsStorageService
{
    protected string $dir;

    public function __construct()
    {
        $this->dir = storage_path('aiops');

        if (!is_dir($this->dir)) {
            mkdir($this->dir, 0777, true);
        }
    }

    public function readJson(string $file, array $default = []): array
    {
        $path = $this->dir . DIRECTORY_SEPARATOR . $file;

        if (!file_exists($path)) {
            return $default;
        }

        $content = file_get_contents($path);

        if ($content === false || trim($content) === '') {
            return $default;
        }

        $decoded = json_decode($content, true);

        return is_array($decoded) ? $decoded : $default;
    }

    public function writeJson(string $file, array $data): void
    {
        $path = $this->dir . DIRECTORY_SEPARATOR . $file;

        file_put_contents(
            $path,
            json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)
        );
    }
}