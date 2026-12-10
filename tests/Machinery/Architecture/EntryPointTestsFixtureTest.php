<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use PHPUnit\Framework\TestCase;
use Tests\Architecture\Support\EntryPoints\EntryAttributeReader;
use Tests\Architecture\Support\EntryPoints\EntryFault;
use Tests\Architecture\Support\EntryPoints\EntryPoint;
use Tests\Architecture\Support\EntryPoints\EntryTestFault;
use Tests\Architecture\Support\EntryPoints\EntryTestResult;
use Tests\Architecture\Support\EntryPoints\EntryType;
use Tests\Architecture\Support\EntryPoints\LoaderEntryList;
use Tests\Architecture\Support\EntryPoints\NamedEntry;
use Tests\Architecture\Support\MachineryTestScan;
use Tests\Fixtures\EntryPointTests\TestedRead;
use Tests\Fixtures\EntryPointTests\UntestedRead;

/**
 * The entry test findings on fixture entries: an entry no test names is listed with what to write, a test at its
 * entry's path without the attribute with the attribute to add, a test outside its folder with the folder to move it
 * to, and a test of no kind with what to do about it.
 */
final class EntryPointTestsFixtureTest extends TestCase
{
    private const string SAVE = 'POST settings.save';

    private const string STOP = 'claude-code Stop';

    public function test_a_read_with_no_test_and_a_read_test_in_the_wrong_folder_are_listed(): void
    {
        $misplacedTest = new NamedEntry(
            'tests/Machinery/TestedReadTest.php',
            'TestedReadTest',
            EntryType::Read,
            TestedRead::class,
        );
        $results = new EntryTestResult(
            [LoaderEntryList::entryOf(UntestedRead::class), LoaderEntryList::entryOf(TestedRead::class)],
            [$misplacedTest],
            [],
        );

        $this->assertSame([[EntryFault::Untested, UntestedRead::class]], self::keysOf($results->untested()));
        $this->assertSame([[EntryFault::Misplaced, TestedRead::class]], self::keysOf($results->misplaced()));
    }

    public function test_a_read_test_in_a_domain_is_placed_only_at_its_path_there(): void
    {
        $domainTest = new NamedEntry(
            'domain/Tasks/tests/Reads/TestedReadTest.php',
            'TestedReadTest',
            EntryType::Read,
            TestedRead::class,
        );
        $strayTest = new NamedEntry(
            'domain/Tasks/tests/Machinery/TestedReadTest.php',
            'TestedReadTest',
            EntryType::Read,
            TestedRead::class,
        );
        $results = new EntryTestResult([LoaderEntryList::entryOf(TestedRead::class)], [$domainTest, $strayTest], []);

        $this->assertSame([[EntryFault::Misplaced, TestedRead::class]], self::keysOf($results->misplaced()));
    }

    public function test_each_entry_no_test_names_is_listed_with_what_to_write(): void
    {
        $results = new EntryTestResult(
            [
                new EntryPoint(
                    EntryType::Command,
                    'App\\Commands\\Notes\\ArchiveNote',
                    'tests/Commands/Notes/ArchiveNoteTest.php',
                ),
                new EntryPoint(EntryType::State, 'App\\States\\Drafting', 'tests/States/DraftingTest.php'),
                new EntryPoint(EntryType::Route, 'POST settings.save', 'tests/Routes'),
                new EntryPoint(EntryType::McpTool, 'App\\Mcp\\Tools\\ReadTool', 'tests/Mcp'),
                new EntryPoint(EntryType::Hook, self::STOP, 'tests/Hooks'),
                new EntryPoint(EntryType::Middleware, 'App\\Http\\Middleware\\Gate', 'tests/Middleware/GateTest.php'),
            ],
            [],
            ['tests/States/DraftingTest.php'],
        );

        $actual = self::keysOf($results->untested());
        $this->assertSame([
            [EntryFault::Untested, 'App\\Commands\\Notes\\ArchiveNote'],
            [EntryFault::WithoutAttribute, 'App\\States\\Drafting'],
            [EntryFault::Untested, self::SAVE],
            [EntryFault::Untested, 'App\\Mcp\\Tools\\ReadTool'],
            [EntryFault::Untested, self::STOP],
            [EntryFault::Untested, 'App\\Http\\Middleware\\Gate'],
        ], $actual);
    }

    public function test_a_test_outside_every_type_is_listed_and_a_unit_or_stand_in_test_is_not(): void
    {
        $attributes = new EntryAttributeReader(base_path('tests/Fixtures/EntryPointTests/Kinds'));

        $this->assertSame([[EntryFault::OfNoType, 'tests/Loose/LooseTest.php']], self::keysOf($attributes->ofNoType()));
    }

    public function test_a_machinery_test_naming_nothing_a_missing_class_or_an_entry_is_listed(): void
    {
        $tests = new MachineryTestScan(base_path('tests/Fixtures/EntryPointTests/Machinery'));

        $actual = self::keysOf($tests->faults());
        $this->assertEqualsCanonicalizing([
            [EntryFault::NamesEntry, 'tests/Machinery/CommandSubjectTest.php'],
            [EntryFault::NamesMissingClass, 'tests/Machinery/MissingSubjectTest.php'],
            [EntryFault::NamesNoEngine, 'tests/Machinery/UnnamedTest.php'],
        ], $actual);
    }

    public function test_an_entry_two_test_classes_name_is_listed_with_both_files(): void
    {
        $results = new EntryTestResult([], [
            new NamedEntry('tests/Routes/Settings/SaveSettingsPageControllerSavePostTest.php', 'SavePostTest', EntryType::Route, self::SAVE),
            new NamedEntry('tests/Routes/Settings/OtherPostTest.php', 'OtherPostTest', EntryType::Route, self::SAVE),
            new NamedEntry('tests/Hooks/StopTest.php', 'StopTest', EntryType::Hook, self::STOP),
            new NamedEntry('tests/Hooks/StopTest.php', 'StopTest', EntryType::Hook, 'claude-code SubagentStop'),
        ], []);

        $this->assertSame([[EntryFault::NamedTwice, self::SAVE]], self::keysOf($results->doubles()));
    }

    /**
     * Each fault's type and subject.
     *
     * @param  list<EntryTestFault>  $faults
     * @return list<array{EntryFault, string}>
     */
    private static function keysOf(array $faults): array
    {
        return array_map(fn (EntryTestFault $fault) => $fault->key(), $faults);
    }
}
