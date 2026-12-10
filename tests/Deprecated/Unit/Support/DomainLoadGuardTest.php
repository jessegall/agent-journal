<?php

declare(strict_types=1);

namespace Tests\Deprecated\Unit\Support;

use App\Support\Reflection\Reflector;
use Tests\Deprecated\Support\Exceptions\DomainNotBooted;
use Tests\Deprecated\TestCase;

/**
 * A core test boots no domain, so a class of a domain it reaches by a name built at run time refuses to load, while
 * a domain's own tests folder stays open.
 */
final class DomainLoadGuardTest extends TestCase
{
    public function test_a_class_of_a_domain_the_test_did_not_boot_refuses_to_load(): void
    {
        $this->expectException(DomainNotBooted::class);

        Reflector::exists('Domain\\Unbooted\\'.'NotBootedHere');
    }

    public function test_a_domains_tests_folder_still_loads(): void
    {
        $this->assertFalse(Reflector::exists('Domain\\Unbooted\\Tests\\'.'NotBootedHere'));
    }
}
