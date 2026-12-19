<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\DeadCode;

use Override;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Support\DeadCode;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;

/**
 * Fixes what DeadCodeTest finds: deletes every class of app and the domains that nothing reachable uses, a test not
 * counting. A command nothing dispatches is never deleted; the run lists them for a decision: each gets an MCP tool or
 * is removed.
 */
final class DeadClassRemover extends RefactorTool
{
    private readonly string $root;

    // ----------[ Steps ]----------

    public function __construct()
    {
        $this->root = dirname(__DIR__, 5);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [$this->deleteDeadClasses(...)];
    }

    /**
     * @param  CodebaseTree  $tree
     * @return void
     */
    private function deleteDeadClasses(CodebaseTree $tree): void
    {
        $findings = DeadCode::of($this->root);

        foreach (array_keys($findings['classes']) as $class) {
            $tree->declaringFileOf($class)?->delete();
        }

        $this->listCommands($findings['commands']);

        self::listSingleUserTypes($findings['singleUser']);
    }

    /**
     * Lists the classes one other class names, which may belong in that class.
     *
     * @param  array<string, string>  $users  the one class that names each class
     */
    private static function listSingleUserTypes(array $users): void
    {
        fwrite(STDERR, DeadCode::LABELS['singleUser'].":\n");

        foreach ($users as $class => $user) {
            fwrite(STDERR, "  {$class} {$user}\n");
        }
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

    // ----------[ Tests ]----------

    /**
     * The tool reads the dead classes of the whole project but deletes only files of the tree it is given, so a tree
     * of an unused class outside app and the domains keeps its file; nothing is written.
     */
    #[Override]
    public static function tests(): RefactorToolTestCase
    {
        return new class extends RefactorToolTestCase
        {
            /**
             * @return list<ToolFixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                return [
                    new ToolFixtureCase(
                        'an unused class outside app and the domains keeps its file',
                        new DeadClassRemover(),
                        ['tests/Fixtures/RefactorTools/RemoveDeadClasses/Orphan.php'],
                    ),
                ];
            }
        };
    }
}
