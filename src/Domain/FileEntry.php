<?php

declare(strict_types=1);

namespace Vfs\Domain;

final class FileEntry
{
    public function __construct(
        public readonly string $name,
        public readonly string $storedPath,
        public readonly int $sizeBytes,
        public readonly string $originalPath,
    ) {}

    public function toArray(): array
    {
        return [
            'name' => $this->name,
            'storedPath' => $this->storedPath,
            'sizeBytes' => $this->sizeBytes,
            'originalPath' => $this->originalPath,
        ];
    }

    public static function fromArray(array $data): self
    {
        return new self(
            $data['name'],
            $data['storedPath'],
            (int)$data['sizeBytes'],
            $data['originalPath']
        );
    }
}
