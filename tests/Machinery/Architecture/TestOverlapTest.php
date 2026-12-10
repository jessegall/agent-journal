<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use Tests\Architecture\Validators\TestOverlapValidator;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\TimeLimits\TimeLimit;
use Tests\Architecture\TestCase;

/**
 * TestOverlapValidator lists tests that rest on near-identical facts and tests a command test already
 * covers, each with its score, so a removal is a calculated choice.
 */
final class TestOverlapTest extends TestCase
{
    private const string FIXTURE = 'tests/Fixtures/TestOverlap';

    public function test_two_tests_on_the_same_facts_overlap_and_a_test_inside_a_command_test_is_covered(): void
    {
        $lines = array_map(fn (string $line) => explode("\t", $line), $this->overlapLines());

        $actual = array_map(fn (array $line) => [$line[0], $line[1], self::method($line[2]), self::method($line[3])], $lines);
        $this->assertSame([
            ['overlap', '1.00', 'test_a_stacked_book_is_on_the_bookcase', 'test_a_stacked_book_is_the_only_one'],
            [
                'covered',
                '0.67',
                'test_a_lent_book_leaves_the_bookcase',
                'test_lending_takes_the_book_off_the_bookcase_and_records_the_loan',
            ],
        ], $actual);
    }

    #[TimeLimit(seconds: 60, reason: 'It reads every machinery and unit test of the project and the domains.')]
    public function test_no_two_machinery_or_unit_tests_overlap(): void
    {
        $lines = $this->overlapLinesIn(self::machineryAndUnitFolders());

        $this->assertNoResults($lines, 'Merge each pair into one test, or remove the one the other holds whole.');
    }

    /**
     * The folders of the tests no entry point owns, machinery and unit tests, of the project and each domain; an
     * entry's test owns its entry, so two of them never overlap.
     *
     * @return list<string>
     */
    private static function machineryAndUnitFolders(): array
    {
        $folders = [
            ...DomainFileReader::foldersMatching(base_path('tests/Machinery')),
            ...DomainFileReader::foldersMatching(base_path('tests/Unit')),
            ...DomainFileReader::foldersMatching(base_path('domain/*/tests/Machinery')),
            ...DomainFileReader::foldersMatching(base_path('domain/*/tests/Unit')),
        ];

        return array_values(array_map(static fn (string $folder) => substr($folder, strlen(base_path()) + 1), $folders));
    }

    /**
     * @return list<string>
     */
    private function overlapLines(): array
    {
        return $this->overlapLinesIn([self::FIXTURE]);
    }

    /**
     * @param  list<string>  $paths
     * @return list<string>
     */
    private function overlapLinesIn(array $paths): array
    {
        $testsByFile = self::validatorFindings(TestOverlapValidator::class, $paths);
        $tests = [];

        foreach ($testsByFile as $path => $fileTests) {
            foreach ($fileTests as [$method, $facts]) {
                $tests["{$path}::{$method}"] = $facts;
            }
        }

        return TestOverlapValidator::overlapLines($tests, TestOverlapValidator::OVERLAP_THRESHOLD);
    }

    private static function method(string $test): string
    {
        return substr($test, strrpos($test, '::') + 2);
    }
}
