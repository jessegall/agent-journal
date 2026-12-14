<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support;

use Illuminate\Contracts\Container\Container;

/**
 * Runs refactor tools one after another on one shared tree of the codebase, each seeing what the tools before it
 * changed, and writes the files once, after every tool has run.
 */
final readonly class Refactorer
{
    public function __construct(private Container $container) {}

    /**
     * @param  list<RefactorTool>  $tools
     * @param  CodebaseTree  $tree
     * @param  Committer  $committer
     * @return list<string> the files written, or that a dry run would write
     */
    public function run(array $tools, CodebaseTree $tree, Committer $committer): array
    {
        foreach ($tools as $tool) {
            $tool->run($tree, $committer, $this->container);
        }

        return $committer->writeAll($tree);
    }
}
