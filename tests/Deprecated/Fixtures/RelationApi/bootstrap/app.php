<?php

declare(strict_types=1);

use Illuminate\Foundation\Application;

$project = dirname(__DIR__);
spl_autoload_register(static function (string $class) use ($project): void {
    if (! str_starts_with($class, 'App\\Example\\Models\\')) {
        return;
    }

    $path = $project.'/app/'.str_replace('\\', '/', substr($class, 4)).'.php';

    if (is_file($path)) {
        require $path;
    }
});

return Application::configure(basePath: $project)->withProviders([], withBootstrapProviders: false)->withExceptions()->create();
