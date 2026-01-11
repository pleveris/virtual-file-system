<?php

declare(strict_types=1);

namespace Vfs\Infrastructure;

final class JsonStorage
{
    public function __construct(
        private string $stateFile
    ) {}

    public function load(): array
    {
        if (!is_file($this->stateFile)) {
            return [];
        }

        $raw = file_get_contents($this->stateFile);
        if ($raw === false || trim($raw) === '') {
            return [];
        }

        $data = json_decode($raw, true);
        if (!is_array($data)) {
            throw new \RuntimeException("State file is corrupted: {$this->stateFile}");
        }

        return $data;
    }

    public function save(array $data): void
    {
        $dir = dirname($this->stateFile);
        if (!is_dir($dir)) {
            mkdir($dir, 0777, true);
        }

        $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        if ($json === false) {
            throw new \RuntimeException("Failed to encode state as JSON.");
        }

        file_put_contents($this->stateFile, $json);
    }
}
