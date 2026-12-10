<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Validators\InterfaceLocationValidator;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\TimeLimits\TimeLimit;
use Tests\Architecture\TestCase;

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
            self::misplacedIn([base_path('tests/Fixtures/Interfaces')]),
        );
    }

    public function test_every_interface_of_the_domains_and_the_core_lies_in_a_contracts_folder(): void
    {
        $misplaced = self::misplacedIn([app_path(), ...DomainFileReader::domainCode()]);

        $this->assertNoResults($misplaced, ArchitectureTester::messageOf(InterfaceLocationValidator::class));
    }

    /**
     * @param  list<string>  $folders
     * @return list<string>
     */
    private static function misplacedIn(array $folders): array
    {
        $misplaced = [];

        foreach (ArchitectureTester::findingsInFolders(InterfaceLocationValidator::class, $folders) as $names) {
            array_push($misplaced, ...$names);
        }

        sort($misplaced);

        return $misplaced;
    }
}
