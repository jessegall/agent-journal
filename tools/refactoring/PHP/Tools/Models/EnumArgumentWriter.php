<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Models;

use Override;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\Enum_;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Support\CallTargetReader;
use Tools\Refactoring\PHP\Support\AllowsEveryFile;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\EnumCaseFinder;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\TreeFile;
use Tools\Refactoring\PHP\Support\ValueFlowTracer;

/**
 * Gives a parameter typed as an enum the case, where a call hands it the case's stored value. Run as
 * php tools/refactor enum-arguments [--apply].
 */
final class EnumArgumentWriter extends RefactorTool
{

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->writeCases(...),
        ];
    }

    /**
     * Puts the case in place of each stored value a call hands an enum parameter; a class without a name is read with the
     * class it stands in.
     */
    #[AllowsEveryFile('any call may hand over the stored value of a case')]
    private function writeCases(CodebaseTree $tree): void
    {
        foreach ($tree->files() as $file) {
            foreach ($file->nodesOf(ClassLike::class) as $class) {
                if ($class->name === null) {
                    continue;
                }

                foreach (CallTargetReader::callsIn($class) as [$target, $call]) {
                    if (array_any($call->args, self::isStoredValue(...))) {
                        $this->writeCasesAt($tree, $file, $target, array_values($call->args));
                    }
                }
            }
        }
    }

    /**
     * Puts the case in place of each stored value among the arguments of a call of the method.
     *
     * @param  CodebaseTree  $tree
     * @param  TreeFile  $file
     * @param  string  $target
     * @param  list<Node>  $arguments  the call's arguments, placeholders included
     * @return void
     */
    private function writeCasesAt(CodebaseTree $tree, TreeFile $file, string $target, array $arguments): void
    {
        [$class, $method] = explode('::', $target);

        foreach ($tree->methodOf($class, $method)->params ?? [] as $position => $parameter) {
            if (! $parameter->type instanceof Name) {
                continue;
            }

            $enumName = CodebaseTree::resolvedNameOf($parameter->type);
            $enum = $tree->classDeclaration($enumName);
            $argument = ValueFlowTracer::argumentFor($arguments, $parameter, $position);

            if (! $enum instanceof Enum_ || $argument === null) {
                continue;
            }

            $case = EnumCaseFinder::caseFor($argument->value, $enum);

            if ($case !== null) {
                $file->replace($argument->value, $case);

                $file->import($enumName);
            }
        }
    }

    /**
     * Whether the argument is written as a value an enum may store.
     */
    private static function isStoredValue(Node $argument): bool
    {
        return $argument instanceof Arg && EnumCaseFinder::isStoredValue($argument->value);
    }

    // ----------[ Tests ]----------

    /**
     * The tool on a test that hands a method of its trait the stored values of an enum.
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
                        'a literal and a case value given to an enum parameter become the case; a text parameter is left',
                        new EnumArgumentWriter(),
                        [
                            'tests/Fixtures/RefactorTools/EnumArguments/PaintsDoors.php',
                            'tests/Fixtures/RefactorTools/EnumArguments/DoorPainter.php',
                            'tests/Fixtures/RefactorTools/EnumArguments/Paint/DoorColour.php',
                        ],
                    ),
                ];
            }
        };
    }
}
