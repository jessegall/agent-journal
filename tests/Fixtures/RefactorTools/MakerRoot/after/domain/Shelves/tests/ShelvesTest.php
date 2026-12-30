<?php

declare(strict_types=1);

namespace Acme\Library\Shelves\Tests;

use Acme\Library\Shelves\ShelvesDomain;

final class ShelvesTest
{
    public function test_a_domain_is_made(): ShelvesDomain
    {
        return new ShelvesDomain();
    }
}
