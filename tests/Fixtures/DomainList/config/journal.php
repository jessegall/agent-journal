<?php

declare(strict_types=1);

use Tests\Fixtures\DomainList\Core\Stables\StablesDomain;
use Tests\Fixtures\DomainList\FencesDomain;
use Tests\Fixtures\DomainList\ZebrasDomain;

return [
    'domains' => [
        StablesDomain::class,
        FencesDomain::class,
        ZebrasDomain::class,
    ],
];
