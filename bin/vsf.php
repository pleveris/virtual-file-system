#!/usr/bin/env php

<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use Vfs\Command\Application;
use Vfs\Infrastructure\JsonStorage;
use Vfs\Infrastructure\LocalFileStorage;

$storage = new JsonStorage(__DIR__ . '/../data/state.json');
$fileStore = new LocalFileStorage(__DIR__ . '/../storage/files');

$app = new Application($storage, $fileStore);

try {
    exit($app->run($argv));
} catch (Throwable $e) {
    fwrite(STDERR, "Error: " . $e->getMessage() . PHP_EOL);
    exit(1);
}
