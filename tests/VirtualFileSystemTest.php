<?php

declare(strict_types=1);

namespace Vfs\Tests;

use PHPUnit\Framework\TestCase;
use Vfs\Domain\VirtualFileSystem;
use Vfs\Infrastructure\LocalFileStorage;

final class VirtualFileSystemTest extends TestCase
{
    public function testCreateAndDeleteFolder(): void
    {
        $vfs = new VirtualFileSystem();

        $vfs->mkdir('/root/a');
        $vfs->mkdir('/root/a/b');

        $this->assertStringContainsString("a", $vfs->tree());
        $this->assertStringContainsString("b", $vfs->tree());

        $vfs->rmdir('/root/a/b');
        $this->assertStringNotContainsString("b", $vfs->tree());
    }

    public function testCannotAddDuplicateFilenameInSameFolder(): void
    {
        $dir = sys_get_temp_dir() . '/vfs_test_' . bin2hex(random_bytes(4));
        @mkdir($dir . '/files', 0777, true);

        $store = new LocalFileStorage($dir . '/files');
        $vfs = new VirtualFileSystem();
        $vfs->mkdir('/root/docs');

        $file = $dir . '/hello.txt';
        file_put_contents($file, "hello");

        $vfs->addLocalFile('/root/docs', $file, $store);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage("already exists");
        $vfs->addLocalFile('/root/docs', $file, $store);
    }

    public function testRemoveFileDeletesStoredCopy(): void
    {
        $dir = sys_get_temp_dir() . '/vfs_test_' . bin2hex(random_bytes(4));
        @mkdir($dir . '/files', 0777, true);

        $store = new LocalFileStorage($dir . '/files');
        $vfs = new VirtualFileSystem();
        $vfs->mkdir('/root/docs');

        $file = $dir . '/hello.txt';
        file_put_contents($file, "hello");

        $entry = $vfs->addLocalFile('/root/docs', $file, $store);
        $this->assertFileExists($entry->storedPath);

        $vfs->removeFile('/root/docs', 'hello.txt', $store);
        $this->assertFileDoesNotExist($entry->storedPath);
        $this->assertCount(0, $vfs->listFiles('/root/docs'));
    }

    public function testPersistenceRoundTrip(): void
    {
        $vfs = new VirtualFileSystem();
        $vfs->mkdir('/root/a');
        $vfs->mkdir('/root/a/b');

        $arr = $vfs->toArray();
        $reloaded = VirtualFileSystem::fromArray($arr);

        $this->assertSame($vfs->tree(), $reloaded->tree());
    }
}
