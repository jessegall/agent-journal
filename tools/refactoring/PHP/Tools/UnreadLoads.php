<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools;

use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\TakesArguments;
use Tools\Refactoring\PHP\Support\TreeFile;

/**
 * Lists each #[Load] relationship no handler run of the last test runs ever read, from the lines the tests wrote to
 * storage/framework/testing/load-usage. Run the tests first. With --clear and --apply it deletes those lines for a
 * fresh count.
 */
final class UnreadLoads extends RefactorTool implements TakesArguments
{
    private const string USAGE_FOLDER = 'storage/framework/testing/load-usage';

    private readonly string $folder;

    // ----------[ Steps ]----------

    public function __construct(private readonly bool $isClearing = false)
    {
        $this->folder = dirname(__DIR__, 4).'/'.self::USAGE_FOLDER;
    }

    public static function fromArguments(array $arguments): static
    {
        return new self(in_array('--clear', $arguments, true));
    }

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

    private function clearUsage(CodebaseTree $tree): void
    {
        foreach ($tree->textFilesUnder($this->folder, ['*.txt']) as $file) {
            $file->delete();
        }
    }

    /**
     * Each load, by handler, parameter and relationship, and whether any run read it.
     *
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
     * @return list<string>
     */
    private static function linesOf(TreeFile $file): array
    {
        return array_values(array_filter(explode("\n", $file->code), static fn (string $line) => $line !== ''));
    }
}
