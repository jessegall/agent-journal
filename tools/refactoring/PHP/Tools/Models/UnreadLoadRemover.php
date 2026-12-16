<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Models;

use Closure;
use Illuminate\Container\Container;
use Override;
use ReflectionClass;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tools\Refactoring\PHP\Support\ArgumentReceiver;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\Committer;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\TreeFile;

/**
 * Lists each #[Load] relationship no handler run of the last test runs ever read, from the lines the tests wrote to
 * storage/framework/testing/load-usage. Run the tests first. With --clear and --apply it deletes those lines for a
 * fresh count.
 */
final class UnreadLoadRemover extends RefactorTool implements ArgumentReceiver
{
    /**
     * The usage folder.
     */
    private const string USAGE_FOLDER = 'storage/framework/testing/load-usage';

    private readonly string $folder;

    // ----------[ Steps ]----------

    public function __construct(private readonly bool $isClearing = false)
    {
        $this->folder = dirname(__DIR__, 5).'/'.self::USAGE_FOLDER;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function fromArguments(array $arguments): static
    {
        return new self(in_array('--clear', $arguments, true));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->isClearing ? $this->clearUsage(...) : $this->listUnread(...),
        ];
    }

    /**
     * Prints each load no run read, sorted.
     */
    private function listUnread(CodebaseTree $tree): void
    {
        $usage = $this->usageIn($tree);
        $unread = array_keys(array_filter($usage, static fn (bool $isRead): bool => ! $isRead));

        sort($unread);

        foreach ($unread as $load) {
            echo $load, "\n";
        }

        fwrite(STDERR, count($usage).' loads seen, '.count($unread)." never read\n");
    }

    /**
     * @param  CodebaseTree  $tree
     * @return void
     */
    private function clearUsage(CodebaseTree $tree): void
    {
        foreach ($tree->textFilesUnder($this->folder, ['*.txt']) as $file) {
            $file->delete();
        }
    }

    /**
     * Each load, by handler, parameter and relationship, and whether any run read it.
     *
     * @param  CodebaseTree  $tree
     * @return array<string, bool>
     */
    private function usageIn(CodebaseTree $tree): array
    {
        $usage = [];

        foreach ($tree->textFilesUnder($this->folder, ['*.txt']) as $file) {
            foreach (self::linesOf($file) as $line) {
                [$handler, $parameter, $relationship, $read] = explode("\t", $line);
                $load = "{$handler} \${$parameter} {$relationship}";

                $usage[$load] = ($usage[$load] ?? false) || $read === 'read';
            }
        }

        return $usage;
    }

    /**
     * @param  TreeFile  $file
     * @return list<string>
     */
    private static function linesOf(TreeFile $file): array
    {
        return array_values(array_filter(explode("\n", $file->code), static fn (string $line) => $line !== ''));
    }

    // ----------[ Tests ]----------

    /**
     * The tool reads two usage files of a fixture folder: a load is unread only when no line of any run says read,
     * and clearing marks every usage file deleted. Nothing is written.
     */
    #[Override]
    public static function tests(): RefactorToolTestCase
    {
        return new class extends RefactorToolTestCase
        {
            public function test_a_load_is_listed_only_when_no_run_read_it(): void
            {
                $tree = new CodebaseTree([]);

                ob_start();

                $this->toolOn(false)->run($tree, new Committer(false), new Container());

                $printed = (string) ob_get_clean();

                $this->assertSame(
                    "App\\ListHandler \$inbox members\nApp\\ShowHandler \$session turns\n",
                    $printed,
                );

                $this->assertSame([], $tree->touchedFiles());
            }

            public function test_clearing_marks_every_usage_file_deleted(): void
            {
                $tree = new CodebaseTree([]);

                $this->toolOn(true)->run($tree, new Committer(false), new Container());

                $files = $tree->touchedFiles();

                $this->assertCount(2, $files);
                $this->assertSame([true, true], array_map(static fn (TreeFile $file) => $file->isDeleted(), $files));
            }

            /**
             * The tool reading the fixture folder in place of the project's usage folder.
             */
            private function toolOn(bool $isClearing): UnreadLoadRemover
            {
                $tool = new ReflectionClass(UnreadLoadRemover::class)->newInstanceWithoutConstructor();
                $folder = base_path('tests/Fixtures/RefactorTools/UnreadLoads/usage');

                $set = function (string $folder, bool $isClearing): void {
                    $this->folder = $folder;
                    $this->isClearing = $isClearing;
                };

                Closure::bind($set, $tool, UnreadLoadRemover::class)($folder, $isClearing);

                return $tool;
            }
        };
    }
}
