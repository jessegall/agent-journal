<?php

declare(strict_types=1);

use App\Drivers\DriverServiceProvider;
use App\Http\HttpServiceProvider;
use App\Http\TypeScriptServiceProvider;
use App\Engine\Domains\RebuiltDomainServiceProvider;

/*
 * The app boots through the engine alone: its service provider loads the domains listed in config/journal.php.
 */
return [
    DriverServiceProvider::class,
    HttpServiceProvider::class,
    TypeScriptServiceProvider::class,
    RebuiltDomainServiceProvider::class,
];
