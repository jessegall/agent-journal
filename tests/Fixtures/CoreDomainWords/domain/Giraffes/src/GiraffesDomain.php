<?php

declare(strict_types=1);

namespace Tests\Fixtures\CoreDomainWords\Giraffes;

/**
 * A root domain: it requires nothing.
 */
final class GiraffesDomain
{
    public function requires(): array
    {
        return [];
    }
}
