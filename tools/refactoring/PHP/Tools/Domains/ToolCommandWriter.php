<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Domains;

use Override;
use PhpParser\Modifiers;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\PropertyItem;
use PhpParser\Node\Stmt;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Property;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Validators\Domains\ToolCommandValidator;
use Tools\Refactoring\PHP\Steps\UnusedImportDropper;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\TreeFile;

/**
 * Names the command of each MCP tool in its $command property, and drops a commandFor() that fills the command just as
 * CommandTool does. Takes no arguments.
 */
final class ToolCommandWriter extends RefactorTool
{
    /**
     * The property.
     */
    private const string PROPERTY = 'command';

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->nameCommands(...),
            UnusedImportDropper::class,
        ];
    }

    /**
     * @param  CodebaseTree  $tree
     * @return void
     */
    private function nameCommands(CodebaseTree $tree): void
    {
        foreach ($tree->files(['commandFor']) as $file) {
            foreach ($file->nodesOf(Class_::class) as $class) {
                $method = ToolCommandValidator::isCommandTool($class) ? $class->getMethod(ToolCommandValidator::METHOD) : null;

                if ($method !== null) {
                    $this->nameCommand($file, $class, $method);
                }
            }
        }
    }

    /**
     * Writes the property when the tool does not have it, and drops a method the base makes needless.
     */
    private function nameCommand(TreeFile $file, Class_ $class, ClassMethod $method): void
    {
        $built = ToolCommandValidator::builtCommandOf($method);

        if ($built !== null && $built->class instanceof Name && $class->getProperty(self::PROPERTY) === null) {
            $name = new ClassConstFetch($built->class, 'class');
            $item = new PropertyItem(self::PROPERTY, $name);
            $property = new Property(Modifiers::PROTECTED, [$item], type: new Identifier('string'));

            array_splice($class->stmts, $this->positionAfterProperties($class), 0, [$property]);

            $file->markChanged();
        }

        if (ToolCommandValidator::isNeedless($method)) {
            $class->stmts = array_values(array_filter(
                $class->stmts,
                static fn (Stmt $statement): bool => $statement !== $method,
            ));

            $file->markChanged();
        }
    }

    /**
     * The place after the last property of the class, or its start when it has none.
     */
    private function positionAfterProperties(Class_ $class): int
    {
        $position = 0;

        foreach ($class->stmts as $index => $statement) {
            if ($statement instanceof Property) {
                $position = $index + 1;
            }
        }

        return $position;
    }

    // ----------[ Tests ]----------

    /**
     * A tool names its command, and keeps its commandFor() only when it does more than the base.
     */
    #[Override]
    public static function tests(): RefactorToolTestCase
    {
        return new class extends RefactorToolTestCase
        {
            /**
             * The folder.
             */
            private const string FOLDER = 'tests/Fixtures/RefactorTools/ToolCommands';

            /**
             * @return list<ToolFixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                return [
                    new ToolFixtureCase(
                        'A tool names its command; a commandFor that looks something up stays.',
                        new ToolCommandWriter(),
                        [
                            self::FOLDER.'/ChangeTaskTool.php',
                            self::FOLDER.'/CloseTaskTool.php',
                        ],
                    ),
                ];
            }
        };
    }
}
