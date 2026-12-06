<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Support\InterfaceLocation;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * Every interface of a domain or the core lives in a Contracts folder of the area that uses it.
 */
#[TimeLimit(seconds: 15, reason: 'It parses the project files it judges.')]
final class InterfaceLocationTest extends TestCase
{
    public function test_an_interface_outside_a_contracts_folder_is_named_and_one_inside_passes(): void
    {
        $this->assertSame(
            ['Tests\\Fixtures\\Interfaces\\Loose\\PaysOrder'],
            InterfaceLocation::misplacedIn([base_path('tests/Fixtures/Interfaces')]),
        );
    }

    public function test_every_interface_of_the_domains_and_the_core_lies_in_a_contracts_folder(): void
    {
        $this->assertNoResults(InterfaceLocation::misplacedIn([app_path(), ...DomainFileReader::domainCode()]));
    }
}
