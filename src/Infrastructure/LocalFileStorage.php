<?php

declare(strict_types=1);

namespace Vfs\Infrastructure;

final class LocalFileStorage
{
    public function __construct(
        private readonly string $baseDir,
    ) {}

    public function store(string $localPath): string
    {
        if (!is_file($localPath)) {
            throw new \RuntimeException("Cannot store missing file: {$localPath}");
        }

        if (!is_dir($this->baseDir)) {
            mkdir($this->baseDir, 0777, true);
        }

        $id = bin2hex(random_bytes(16));
        $dest = rtrim($this->baseDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $id;

        if (!copy($localPath, $dest)) {
            throw new \RuntimeException("Failed to copy file into storage.");
        }

        return $dest;
    }

    public function delete(string $storedPath): void
    {
        if (is_file($storedPath)) {
            @unlink($storedPath);
        }
    }
}
