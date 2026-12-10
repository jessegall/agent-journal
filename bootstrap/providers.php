<?php

declare(strict_types=1);

use App\Drivers\DriverServiceProvider;
use App\Engine\Domains\RebuiltDomainServiceProvider;

/*
 * The app boots through the engine alone: its service provider loads the domains listed in bootstrap/engine-domains.php.
 */
return [
    DriverServiceProvider::class,
    RebuiltDomainServiceProvider::class,
];
