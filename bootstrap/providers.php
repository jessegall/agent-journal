<?php

declare(strict_types=1);

use App\Drivers\DriverServiceProvider;
use App\Engine\Domains\RebuiltDomainServiceProvider;
use App\Engine\Secrets\SecretsServiceProvider;
use App\Http\HttpServiceProvider;
use App\Http\TypeScriptServiceProvider;

/*
 * The app boots through the engine alone: its service provider loads the domains listed in config/journal.php.
 */
return [
    DriverServiceProvider::class,
    HttpServiceProvider::class,
    TypeScriptServiceProvider::class,
    RebuiltDomainServiceProvider::class,
    SecretsServiceProvider::class,
];
