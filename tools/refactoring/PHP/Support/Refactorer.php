<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support;

use Illuminate\Contracts\Container\Container;

/**
 * Runs refactor tools one after another on one shared tree of the codebase, each seeing what the tools before it
 * changed and each stopped when it runs past a minute, and writes the files once, after every tool has run.
 */
final readonly class Refactorer
{
    /**
     * The most seconds one tool may run: a tool takes seconds, so one that reaches this is stopped before anything is
     * written.
     */
    public const int TOOL_SECONDS_LIMIT = 60;

    public function __construct(private Container $container) {}

    /**
     * @param  list<RefactorTool>  $tools
     * @param  CodebaseTree  $tree
     * @param  Committer  $committer
     * @return list<string> the files written, or that a dry run would write
     */
    public function run(array $tools, CodebaseTree $tree, Committer $committer): array
    {
        self::guardFailures();

        foreach ($tools as $tool) {
            set_time_limit(self::TOOL_SECONDS_LIMIT);

            $tool->run($tree, $committer, $this->container);
        }

        set_time_limit(0);

        return $committer->writeAll($tree);
    }

    /**
     * Makes a fatal tool error end the process with a failure status.
     */
    public static function guardFailures(): void
    {
        register_shutdown_function(self::explainTimeOut(...));
    }

    /**
     * Says, when a tool ran past its minute, that its code is at fault and how such a tool is written instead.
     */
    private static function explainTimeOut(): void
    {
        $error = error_get_last();

        if ($error === null || ! in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR], true)) {
            return;
        }

        if (str_contains($error['message'], 'Maximum execution time')) {
            $limit = self::TOOL_SECONDS_LIMIT;

            fwrite(STDERR, <<<TEXT

            A refactor tool ran for more than {$limit} seconds and was stopped; nothing was written.
            A tool takes seconds. This one most likely reads the codebase again and again, or walks the tree its own way.
            Check the code you wrote in it: read files through \$tree->files(<words>) and nodesOf(<class>, <words>), read a
            node and what it changes in one pass, and use the shared parts the tools hand you (TypeFamilyIndex,
            CallTargetReader, RenameMembersStep) instead of a walk of your own. See
            section 14 of .ai/guidelines/developing-the-journal.md.

            TEXT);
        }

        exit(1);
    }
}
