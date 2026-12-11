<?php

declare(strict_types=1);

namespace Tests\Fixtures\CoreDomainWords\Zebras;

/**
 * A domain built on the Giraffes domain.
 */
final class ZebrasDomain
{
    public function requires(): array
    {
        return [GiraffesDomain::class];
    }
}
