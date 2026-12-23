<?php

declare(strict_types=1);

use App\Drivers\DriverServiceProvider;
use App\Engine\Domains\EngineServiceProvider;
use App\Engine\Secrets\SecretsServiceProvider;
use App\Engine\Shell\ShellServiceProvider;
use App\Http\HttpServiceProvider;
use App\Http\TypeScriptServiceProvider;
use Tests\Support\Development\DevelopmentServiceProvider;

/*
 * The app boots through the engine alone: its service provider loads the domains listed in config/journal.php.
 */
return [
    DriverServiceProvider::class,
    HttpServiceProvider::class,
    TypeScriptServiceProvider::class,
    EngineServiceProvider::class,
    SecretsServiceProvider::class,
    ShellServiceProvider::class,
    // Only where the development packages are installed.
    ...(class_exists(DevelopmentServiceProvider::class) ? [DevelopmentServiceProvider::class] : []),
];
