<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Support\JournalReferenceScan;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * A comment, a string or a guideline says its reason in plain words: it never points at this project's own rules,
 * tasks, documents, plans, messages or owner decisions by number, which someone else opening the code does not have.
 */
#[TimeLimit(seconds: 20, reason: 'It reads every source file of the project.')]
final class JournalReferenceTest extends TestCase
{
    private const array FOLDERS = ['app', 'domain', 'tests', 'tools', 'scripts', '.docker', 'resources', 'config', 'database', '.ai/guidelines'];

    private const array SOURCE_ENDINGS = ['.php', '.sh', '.ts', '.vue', '.js', '.py', '.css', 'Dockerfile', '.conf', '.md'];

    public function test_no_comment_points_at_a_journal_record(): void
    {
        $found = [];

        foreach ($this->sourceFiles() as $path) {
            array_push($found, ...JournalReferenceScan::in($path, (string) file_get_contents(base_path($path))));
        }

        $this->assertNoResults($found);
    }

    public function test_a_comment_naming_a_rule_and_a_string_naming_an_owner_decision_are_pointed_out_and_an_example_record_is_not(): void
    {
        $path = 'tests/Fixtures/JournalReferences/ReferringComment.php';

        $this->assertSame([$path.':8', $path.':12'], JournalReferenceScan::in($path, (string) file_get_contents(base_path($path))));
    }

    /**
     * @return list<string>
     */
    private function sourceFiles(): array
    {
        $listed = (string) shell_exec('git -C '.escapeshellarg(base_path()).' ls-files '.implode(' ', self::FOLDERS));

        return array_values(array_filter(
            explode("\n", $listed),
            fn (string $path) => $path !== ''
                && ! str_starts_with($path, 'tests/Fixtures/JournalReferences/')
                && ! str_starts_with($path, 'tests/Architecture/FrozenModelWrites/')
                && ! str_contains($path, '/testdata/')
                && is_file(base_path($path))
                && array_any(self::SOURCE_ENDINGS, fn (string $ending) => str_ends_with($path, $ending)),
        ));
    }
}
