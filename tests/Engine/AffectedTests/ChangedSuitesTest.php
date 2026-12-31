<?php

declare(strict_types=1);

namespace Tests\Engine\AffectedTests;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\AffectedTests\ChangedSuites;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ChangedSuites::class)]
final class ChangedSuitesTest extends EngineTestCase
{
    /**
     * The folders with tests there are.
     */
    private const array FOLDERS = [
        'domain/Core/Agents/tests',
        'domain/Notes/tests',
        'domain/Tasks/tests',
        'tests/Engine',
        'tests/PageSwitches',
        'tests/Screens',
        'tests/Tasks',
    ];

    /**
     * A changed file with the suites it has tested whole.
     *
     * @return array<string, array{string, list<string>}>
     */
    public static function changes(): array
    {
        return [
            'a domain is tested whole, also where all domains are on' => [
                'domain/Tasks/src/Models/Task.php',
                ['domain/Tasks/tests', 'tests/Tasks'],
            ],
            'a domain of the core' => ['domain/Core/Agents/src/Models/Agent.php', ['domain/Core/Agents/tests']],
            'the engine' => ['app/Engine/Bus/CommandBus.php', ['tests/Engine']],
            'a page has the walk over the pages too' => [
                'domain/Notes/src/Http/Pages/NotesIndexPage.php',
                ['domain/Notes/tests', 'tests/PageSwitches'],
            ],
            'a screen of the terminal has the walk over those too' => [
                'domain/Notes/resources/terminal/lib/notes.sh',
                ['domain/Notes/tests', 'tests/Screens'],
            ],
            'a file nothing tests' => ['README.md', []],
        ];
    }

    /**
     * @param  string  $file
     * @param  list<string>  $suites
     */
    #[DataProvider('changes')]
    public function test_a_change_has_whole_suites_tested_and_names_the_others(string $file, array $suites): void
    {
        $changed = ChangedSuites::of([$file], [], self::FOLDERS);

        $this->assertSame($suites, array_keys($changed->suites));
        $this->assertSame(array_values(array_diff(self::FOLDERS, $suites)), $changed->leftOut);
    }

    public function test_of_the_other_suites_only_the_tests_that_changed_or_reach_the_change_run(): void
    {
        $reached = ['domain/Notes/tests/Pages/NotesIndexPageTest.php', 'domain/Tasks/tests/Models/TaskTest.php'];
        $changedTest = 'domain/Notes/tests/Commands/CreateNoteTest.php';
        $changed = ChangedSuites::of(['domain/Tasks/src/Models/Task.php'], $reached, self::FOLDERS);

        $this->assertSame([$reached[0]], $changed->tests);
        $this->assertSame([...array_keys($changed->suites), $reached[0]], $changed->paths());

        $isolated = ChangedSuites::of(['tests/Http/HomeTest.php', $changedTest], [], ['tests/Engine']);

        $this->assertSame([$changedTest, 'tests/Http/HomeTest.php'], $isolated->tests);
    }

    public function test_the_calls_of_everything_run_only_when_asked_for(): void
    {
        $everyPage = 'tests/Everything/EveryPageTest.php';
        $changed = ChangedSuites::of([$everyPage], [$everyPage], self::FOLDERS);

        $this->assertSame([], $changed->paths());
    }

    public function test_the_walk_over_an_extension_runs_only_in_its_own_command(): void
    {
        $walk = 'tests/Extension/ExtensionPageTest.php';
        $changed = ChangedSuites::of([$walk], [$walk], self::FOLDERS);

        $this->assertSame([], $changed->paths());
    }
}
