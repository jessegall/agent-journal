<?php

declare(strict_types=1);

use App\Engine\Sessions\HookWorkerPool;
use Symfony\Component\Console\Input\ArgvInput;

require dirname(__DIR__, 2).'/vendor/autoload.php';

$workers = (int) $argv[1];
$parent = getmypid();

(new HookWorkerPool())->run($workers, static function (int $place) use ($workers, $parent): never {
    $app = require dirname(__DIR__, 2).'/bootstrap/app.php';
    $arguments = ['artisan', 'journal:handle-hook-events', "--place=$place", "--workers=$workers", "--parent=$parent"];
    $input = new ArgvInput($arguments);

    exit($app->handleCommand($input));
});
