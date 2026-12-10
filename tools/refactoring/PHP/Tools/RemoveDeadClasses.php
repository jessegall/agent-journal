<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools;

use Tests\Architecture\Support\DeadCode;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;

/**
 * Fixes what DeadCodeTest finds: deletes every class of app and the domains that nothing reachable uses, a test not
 * counting. A command nothing dispatches is never deleted; the run lists them for a decision: each gets an MCP tool or
 * is removed.
 */
final class RemoveDeadClasses extends RefactorTool
{
    private readonly string $root;

    // ----------[ Steps ]----------

    public function __construct()
    {
        $this->root = dirname(__DIR__, 4);
    }

    protected function steps(): array
    {
        return [
            $this->deleteDeadClasses(...),
        ];
    }

    private function deleteDeadClasses(CodebaseTree $tree): void
    {
        $findings = DeadCode::of($this->root);

        foreach (array_keys($findings['classes']) as $class) {
            $tree->declaringFileOf($class)?->delete();
        }

        $this->listCommands($findings['commands']);
    }

    /**
     * Lists the commands nothing dispatches, which the user decides on.
     *
     * @param  array<string, string>  $commands  the file of each command class
     */
    private function listCommands(array $commands): void
    {
        fwrite(STDERR, DeadCode::LABELS['commands'].":\n");

        foreach ($commands as $class => $path) {
            fwrite(STDERR, '  '.$class.' '.substr($path, strlen($this->root) + 1)."\n");
        }
    }
}
