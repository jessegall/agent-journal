<?php

declare(strict_types=1);

namespace Tests\Engine\AffectedTests;

use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\AffectedTests\TypeChecks;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(TypeChecks::class)]
final class TypeChecksTest extends EngineTestCase
{
    /**
     * @param  list<string>  $files
     * @param  list<string>  $programs
     */
    #[TestWith([['app/Http/Page.php', 'README.md'], ['php']])]
    #[TestWith([['resources/js/pages/Task.vue'], ['node']])]
    #[TestWith([['resources/js/shared/format.ts', 'domain/Tasks/src/Models/Task.php'], ['php', 'node']])]
    #[TestWith([['resources/terminal/end-commands.sh'], []])]
    public function test_a_change_has_only_the_types_checked_it_can_break(array $files, array $programs): void
    {
        $this->assertSame($programs, array_values(array_map(array_first(...), TypeChecks::commandsFor($files))));
    }

    public function test_the_types_of_php_are_checked_in_the_changed_files_alone(): void
    {
        $checked = [
            'app/Http/Page.php',
            'domain/Tasks/src/Models/Task.php',
            'domain/Core/Agents/src/Models/Agent.php',
        ];

        $left = [
            'domain/Tasks/tests/Models/TaskTest.php',
            'domain/Core/Agents/tests/AgentTest.php',
            'tests/Http/PageTest.php',
            'tests/Architecture/ArchitectureTest.php',
            'tests/Support/EngineTestCase.php',
            'tools/refactoring/PHP/RefactorTool.php',
            'domain/Core/Agents/lang/en/agents.php',
            'domain/Tasks/database/migrations/2026_08_01_000000_create_tasks_table.php',
            'config/journal.php',
            'public/index.php',
            'README.md',
        ];

        [$command] = array_values(TypeChecks::commandsFor([...$left, ...$checked]));

        $this->assertSame($checked, array_values(preg_grep('~\.php$~', $command)));
        $this->assertSame([], TypeChecks::commandsFor($left));
    }

    /**
     * PHPStan forgets all it found when a file changes that it can load and does not check. Its own rules stand apart:
     * after a changed rule every file has to be read again.
     */
    public function test_php_stan_checks_or_leaves_out_every_folder_it_can_load(): void
    {
        $settings = (string) file_get_contents(base_path('phpstan.neon'));
        $composer = json_decode((string) file_get_contents(base_path('composer.json')), associative: true);
        $folders = [...$composer['autoload']['psr-4'], ...$composer['autoload-dev']['psr-4']];
        $unnamed = preg_grep('~^(?:app|domain|database|tests|tools/phpstan)/~', $folders, PREG_GREP_INVERT) ?: [];

        foreach (['app/', 'domain/', 'domain/*/tests/*', 'database/*', 'tests/*'] as $path) {
            $this->assertStringContainsString("- {$path}\n", $settings);
        }

        $this->assertNotSame([], $unnamed);

        foreach ($unnamed as $folder) {
            $this->assertStringContainsString('- '.implode('/', array_slice(explode('/', $folder), 0, 2)).'/*', $settings);
        }
    }
}
