<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Validators\ExceptionLocationValidator;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\TimeLimits\TimeLimit;
use Tests\Architecture\TestCase;

/**
 * Every exception class of a domain or the core lives in that domain's or core area's Exceptions folder.
 */
#[TimeLimit(seconds: 15, reason: 'It parses every PHP file of the project.')]
final class ExceptionLocationTest extends TestCase
{
    public function test_an_exception_outside_an_exceptions_folder_is_named_and_one_inside_passes(): void
    {
        $this->assertSame(
            ['Tests\Fixtures\Exceptions\Loose\OrderRefused'],
            self::misplacedIn([base_path('tests/Fixtures/Exceptions')]),
        );
    }

    public function test_every_exception_of_the_domains_the_core_and_test_support_lies_in_an_exceptions_folder(): void
    {
        $misplaced = self::misplacedIn([app_path(), ...DomainFileReader::domainCode(), base_path('tests/Support')]);

        $this->assertNoResults($misplaced, ArchitectureTester::messageOf(ExceptionLocationValidator::class));
    }

    /**
     * @param  list<string>  $folders
     * @return list<string>
     */
    private static function misplacedIn(array $folders): array
    {
        $misplaced = [];

        foreach (ArchitectureTester::findingsInFolders(ExceptionLocationValidator::class, $folders) as $classes) {
            array_push($misplaced, ...$classes);
        }

        sort($misplaced);

        return $misplaced;
    }
}
