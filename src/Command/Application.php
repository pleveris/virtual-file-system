<?php

declare(strict_types=1);

namespace Vfs\Command;

use Vfs\Domain\VirtualFileSystem;
use Vfs\Infrastructure\JsonStorage;
use Vfs\Infrastructure\LocalFileStorage;

final class Application
{
    public function __construct(
        private readonly JsonStorage $storage,
        private readonly LocalFileStorage $fileStorage,
    ) {}

    public function run(array $argv): int
    {
        $cmd = $argv[1] ?? 'help';

        $vfs = $this->loadVfs();

        try {
            return match ($cmd) {
                'help' => $this->help(),
                'mkdir' => $this->mkdir($vfs, $argv),
                'rmdir' => $this->rmdir($vfs, $argv),
                'tree' => $this->tree($vfs),
                'add-file' => $this->addFile($vfs, $argv),
                'rm-file' => $this->removeFile($vfs, $argv),
                'ls' => $this->ls($vfs, $argv),
                default => $this->unknown($cmd),
            };
        }
    }

    private function loadVfs(): VirtualFileSystem
    {
        $data = $this->storage->load();
        return $data ? VirtualFileSystem::fromArray($data) : new VirtualFileSystem();
    }

    private function persist(VirtualFileSystem $vfs): void
    {
        $this->storage->save($vfs->toArray());
    }

    private function help(): int
    {
        echo <<<TXT
Virtual FS CLI

Commands:
  php bin/vfs.php help
  php bin/vfs.php tree
  php bin/vfs.php mkdir /root/path/to/folder
  php bin/vfs.php rmdir /root/path/to/folder
  php bin/vfs.php ls /root/path/to/folder
  php bin/vfs.php add-file /root/path/to/folder /absolute/or/relative/local/file.txt
  php bin/vfs.php rm-file /root/path/to/folder file.txt

Notes:
- Root folder is /root and cannot be deleted.
- Files are copied into ./storage/files and referenced from state in ./data/state.json

TXT;
        return 0;
    }

    private function unknown(string $cmd): int
    {
        fwrite(STDERR, "Unknown command: {$cmd}\n");

        return 1;
    }

    private function mkdir(VirtualFileSystem $vfs, array $argv): int
    {
        $path = $argv[2] ?? null;

        if (!$path) {
            throw new \RuntimeException("Usage: mkdir /root/path/to/folder");
        }

        $vfs->mkdir($path);
        $this->persist($vfs);
        echo "Created folder: {$path}\n";

        return 0;
    }

    private function rmdir(VirtualFileSystem $vfs, array $argv): int
    {
        $path = $argv[2] ?? null;

        if (!$path) {
            throw new \RuntimeException("Usage: rmdir /root/path/to/folder");
        }

        $vfs->rmdir($path);
        $this->persist($vfs);
        echo "Deleted folder: {$path}\n";

        return 0;
    }

    private function tree(VirtualFileSystem $vfs): int
    {
        echo $vfs->tree();

        return 0;
    }

    private function ls(VirtualFileSystem $vfs, array $argv): int
    {
        $path = $argv[2] ?? '/root';
        $files = $vfs->listFiles($path);

        if (!$files) {
            echo "(no files)\n";

            return 0;
        }

        foreach ($files as $f) {
            echo "{$f->name}\t{$f->sizeBytes} bytes\n";
        }

        return 0;
    }

    private function addFile(VirtualFileSystem $vfs, array $argv): int
    {
        $folder = $argv[2] ?? null;
        $local = $argv[3] ?? null;
        if (!$folder || !$local) {
            throw new \RuntimeException("Usage: add-file /root/folder /path/to/local/file");
        }

        $entry = $vfs->addLocalFile($folder, $local, $this->fileStorage);
        $this->persist($vfs);

        echo "Added file '{$entry->name}' to {$folder}\n";

        return 0;
    }

    private function removeFile(VirtualFileSystem $vfs, array $argv): int
    {
        $folder = $argv[2] ?? null;
        $filename = $argv[3] ?? null;

        if (!$folder || !$filename) {
            throw new \RuntimeException("Usage: rm-file /root/folder file.txt");
        }

        $vfs->removeFile($folder, $filename, $this->fileStorage);
        $this->persist($vfs);

        echo "Removed file '{$filename}' from {$folder}\n";

        return 0;
    }
}
