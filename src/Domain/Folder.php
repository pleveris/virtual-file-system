<?php

declare(strict_types=1);

namespace Vfs\Domain;

final class Folder
{
    /** @var array<string, Folder> */
    private array $children = [];

    /** @var array<string, FileEntry> keyed by filename */
    private array $files = [];

    public function __construct(
        private string $name
    ) {}

    public function name(): string
    {
        return $this->name;
    }

    public function hasChild(string $name): bool
    {
        return isset($this->children[$name]);
    }

    public function child(string $name): Folder
    {
        if (!isset($this->children[$name])) {
            throw new \RuntimeException("Folder '{$name}' does not exist.");
        }
        return $this->children[$name];
    }

    public function addChild(Folder $folder): void
    {
        $n = $folder->name();
        if (isset($this->children[$n])) {
            throw new \RuntimeException("Folder '{$n}' already exists.");
        }
        $this->children[$n] = $folder;
    }

    public function removeChild(string $name): void
    {
        if (!isset($this->children[$name])) {
            throw new \RuntimeException("Folder '{$name}' does not exist.");
        }
        unset($this->children[$name]);
    }

    /** @return array<string, Folder> */
    public function children(): array
    {
        return $this->children;
    }

    public function hasFile(string $filename): bool
    {
        return isset($this->files[$filename]);
    }

    public function addFile(FileEntry $file): void
    {
        if ($this->hasFile($file->name)) {
            throw new \RuntimeException("File '{$file->name}' already exists in this folder.");
        }
        $this->files[$file->name] = $file;
    }

    public function removeFile(string $filename): FileEntry
    {
        if (!$this->hasFile($filename)) {
            throw new \RuntimeException("File '{$filename}' does not exist in this folder.");
        }
        $file = $this->files[$filename];
        unset($this->files[$filename]);
        return $file;
    }

    /** @return FileEntry[] */
    public function files(): array
    {
        return array_values($this->files);
    }

    public function toArray(): array
    {
        return [
            'name' => $this->name,
            'children' => array_map(fn(Folder $f) => $f->toArray(), $this->children),
            'files' => array_map(fn(FileEntry $e) => $e->toArray(), $this->files),
        ];
    }

    public static function fromArray(array $data): self
    {
        $folder = new self($data['name']);

        foreach (($data['files'] ?? []) as $filename => $fileArr) {
            $folder->files[$filename] = FileEntry::fromArray($fileArr);
        }

        foreach (($data['children'] ?? []) as $childName => $childArr) {
            $folder->children[$childName] = self::fromArray($childArr);
        }

        return $folder;
    }
}
