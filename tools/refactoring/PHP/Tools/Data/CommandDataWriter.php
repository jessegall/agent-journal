<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Data;

use App\Engine\Data\CommandData;
use Override;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Stmt\ClassMethod;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Support\KeyedBuildReader;
use Tools\Refactoring\PHP\Support\AllowsEveryFile;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\RelationApiWriter;
use Tools\Refactoring\PHP\Support\TypeFamilyIndex;

/**
 * Fixes what CommandDataValidator finds in from([...]): the values go to the Data's own new(...), in its order, by name
 * after one that is left out. A class without new(...) is listed for a hand fix.
 */
final class CommandDataWriter extends RefactorTool
{

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [$this->makeWithNew(...)];
    }

    /**
     * Writes new(...) in place of each from() of an array keyed by hand.
     */
    #[AllowsEveryFile('it reads the family of every class to find the Data of commands')]
    private function makeWithNew(CodebaseTree $tree): void
    {
        $types = new TypeFamilyIndex($tree);

        foreach ($tree->files('::from(') as $file) {
            foreach (KeyedBuildReader::buildsIn($file->statements) as $build) {
                $class = KeyedBuildReader::classOf($build);

                if (! $types->isBelow($class, CommandData::class)) {
                    continue;
                }

                $method = $tree->classDeclaration($class)?->getMethod('new');

                if ($method === null) {
                    fwrite(STDERR, "{$file->path}:{$build->getStartLine()}: give {$class} a new(...) by hand\n");

                    continue;
                }

                $arguments = self::argumentsOf($method, KeyedBuildReader::valuesOf($build));

                $file->replace($build, new StaticCall(clone $build->class, new Identifier('new'), $arguments));
            }
        }
    }

    /**
     * The values in the order of the method's parameters, by name after one that is left out and for a list of several.
     *
     * @param  ClassMethod  $method
     * @param  array<string, Expr>  $values
     * @return list<Arg>
     */
    private static function argumentsOf(ClassMethod $method, array $values): array
    {
        $arguments = [];
        $isNamed = false;

        foreach ($method->params as $parameter) {
            $name = RelationApiWriter::parameterName($parameter);

            if (! isset($values[$name])) {
                $isNamed = true;

                continue;
            }

            $takesName = $isNamed || $parameter->variadic;

            $arguments[] = new Arg($values[$name], name: $takesName ? new Identifier($name) : null);
        }

        return $arguments;
    }

    // ----------[ Tests ]----------

    /**
     * {@inheritDoc}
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
                        'a Data of a command made from an array is made with its own new(...)',
                        new CommandDataWriter(),
                        [
                            'tests/Fixtures/RefactorTools/CommandData/ParcelData.php',
                            'tests/Fixtures/RefactorTools/CommandData/Mailroom.php',
                        ],
                    ),
                ];
            }
        };
    }
}
