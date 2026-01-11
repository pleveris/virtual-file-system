<?php

declare(strict_types=1);

namespace Vfs\Domain;

use Vfs\Infrastructure\LocalFileStorage;

final class VirtualFileSystem
{
    private Folder $root;

    public function __construct(
        ?Folder $root = null
    ) {
        $this->root = $root ?? new Folder('root');
    }

    public function root(): Folder
    {
        return $this->root;
    }

    public function mkdir(string $path): void
    {
        [$parent, $name] = $this->resolveParentAndName($path);
        $parent->addChild(new Folder($name));
    }

    public function rmdir(string $path): void
    {
        if ($this->normalize($path) === '/root') {
            throw new \RuntimeException("Cannot delete root.");
        }
        [$parent, $name] = $this->resolveParentAndName($path);
        $parent->removeChild($name);
    }

    /** @return FileEntry[] */
    public function listFiles(string $folderPath): array
    {
        $folder = $this->resolveFolder($folderPath);

        return $folder->files();
    }

    public function addLocalFile(string $folderPath, string $localPath, LocalFileStorage $store): FileEntry
    {
        if (!is_file($localPath)) {
            throw new \RuntimeException("Local file not found: {$localPath}");
        }

        $folder = $this->resolveFolder($folderPath);
        $filename = basename($localPath);

        if ($folder->hasFile($filename)) {
            throw new \RuntimeException("File '{$filename}' already exists in '{$folderPath}'.");
        }

        $storedPath = $store->store($localPath);

        $entry = new FileEntry(
            name: $filename,
            storedPath: $storedPath,
            sizeBytes: filesize($localPath) ?: 0,
            originalPath: $localPath,
        );

        $folder->addFile($entry);

        return $entry;
    }

    public function removeFile(string $folderPath, string $filename, LocalFileStorage $store): void
    {
        $folder = $this->resolveFolder($folderPath);
        $entry = $folder->removeFile($filename);
        $store->delete($entry->storedPath);
    }

    public function tree(): string
    {
        return $this->renderTree($this->root, prefix: '', isLast: true);
    }

    public function toArray(): array
    {
        return ['root' => $this->root->toArray()];
    }

    public static function fromArray(array $data): self
    {
        $root = $data['root'] ?? ['name' => 'root', 'children' => [], 'files' => []];

        return new self(Folder::fromArray($root));
    }

    private function normalize(string $path): string
    {
        $path = trim($path);

        if ($path === '') {
            return '/root';
        }

        if ($path[0] !== '/') {
            $path = '/' . $path;
        }

        $path = preg_replace('#/+#', '/', $path) ?? $path;
        $path = rtrim($path, '/');

        return $path === '' ? '/root' : $path;
    }

    private function resolveFolder(string $path): Folder
    {
        $path = $this->normalize($path);

        if ($path === '/root') {
            return $this->root;
        }

        $parts = explode('/', ltrim($path, '/'));

        if (($parts[0] ?? '') !== 'root') {
            throw new \RuntimeException("Path must start with /root");
        }
        array_shift($parts);

        $current = $this->root;

        foreach ($parts as $p) {
            if ($p === '') continue;
            $current = $current->child($p);
        }

        return $current;
    }

    /** @return array{0: Folder, 1: string} */
    private function resolveParentAndName(string $path): array
    {
        $path = $this->normalize($path);

        if ($path === '/root') {
            throw new \RuntimeException("Operation not allowed on root path directly.");
        }

        $parts = explode('/', ltrim($path, '/'));

        if (($parts[0] ?? '') !== 'root') {
            throw new \RuntimeException("Path must start with /root");
        }

        $name = array_pop($parts);

        if ($name === null || $name === '') {
            throw new \RuntimeException("Invalid path: {$path}");
        }

        $parentPath = '/' . implode('/', $parts);
        $parent = $this->resolveFolder($parentPath);

        return [$parent, $name];
    }

    private function renderTree(Folder $folder, string $prefix, bool $isLast): string
    {
        $line = $prefix . ($prefix === '' ? '' : ($isLast ? '└── ' : '├── ')) . $folder->name() . PHP_EOL;

        $children = array_values($folder->children());
        $count = count($children);

        foreach ($children as $i => $child) {
            $last = ($i === $count - 1);
            $nextPrefix = $prefix . ($prefix === '' ? '' : ($isLast ? '    ' : '│   '));
            $line .= $this->renderTree($child, $nextPrefix, $last);
        }

        return $line;
    }
}
