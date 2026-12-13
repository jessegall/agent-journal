<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Domains;

use Override;
use PhpParser\Node\Stmt\Class_;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Validators\Domains\HandlerCommandFirstValidator;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;

/**
 * Fixes what HandlerCommandFirstValidator finds: moves the handled command to the front of handle()'s parameters.
 * The bus binds them by type, so no caller changes. Takes no arguments.
 */
final class HandlerCommandFirst extends RefactorTool
{

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->moveCommandFirst(...),
        ];
    }

    /**
     * Moves the command parameter of each such handle() to the front.
     */
    private function moveCommandFirst(CodebaseTree $tree): void
    {
        foreach ($tree->files(['Handles']) as $file) {
            foreach ($file->find(HandlerCommandFirstValidator::isLateCommandHandler(...)) as $class) {
                $handle = $class instanceof Class_ ? $class->getMethod('handle') : null;

                if ($handle === null || ! $class instanceof Class_) {
                    continue;
                }

                $position = HandlerCommandFirstValidator::commandPositionIn($class, $handle) ?? 0;
                $command = array_splice($handle->params, $position, 1);

                $handle->params = [
                    ...$command,
                    ...$handle->params,
                ];

                $file->markChanged();
            }
        }
    }

    // ----------[ Tests ]----------

    /**
     * The handled command moves to the front of handle(), and nothing else changes.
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
                        'The handled command is taken first.',
                        new HandlerCommandFirst(),
                        [
                            'tests/Fixtures/RefactorTools/HandlerCommandFirst/ShelfHandlers.php',
                        ],
                    ),
                ];
            }
        };
    }
}
