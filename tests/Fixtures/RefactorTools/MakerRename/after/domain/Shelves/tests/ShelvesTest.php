<?php

declare(strict_types=1);

namespace Acme\Archive\Shelves\Tests;

use Acme\Archive\Shelves\ShelvesDomain;

final class ShelvesTest
{
    public function test_a_domain_is_made(): ShelvesDomain
    {
        return new ShelvesDomain();
    }
}
