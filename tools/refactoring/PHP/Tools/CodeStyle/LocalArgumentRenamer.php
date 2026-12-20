<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\CodeStyle;

use App\Engine\Domains\ResourceFilters;
use Override;
use PhpParser\Node;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\ClassMethod;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Support\LocalArgumentNamer;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\RelationApiWriter;
use Tools\Refactoring\PHP\Support\TypeFamilyIndex;

/**
 * Renames each local handed to a constructor after the parameter it fills, and each that holds a chain of filters to
 * $filters, where every such call agrees on the name and no other variable of the method holds it. Takes no arguments.
 */
final class LocalArgumentRenamer extends RefactorTool
{

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [$this->renameLocals(...)];
    }

    /**
     * Renames the locals of every method.
     */
    private function renameLocals(CodebaseTree $tree): void
    {
        $parametersOf = self::constructorParametersOf($tree, ?);
        $families = new TypeFamilyIndex($tree);

        $givesFilters = static fn (string $class, string $name): bool => $families->isBelow($class, ResourceFilters::class)
            && self::givesItself($tree->methodOf($class, $name));

        foreach ($tree->files(['new ', 'Filters::']) as $file) {
            foreach ($file->nodesOf(ClassMethod::class) as $method) {
                foreach (LocalArgumentNamer::renamesIn($method, $parametersOf, $givesFilters) as [$local, $parameter]) {
                    foreach ($file->find(static fn (Node $node): bool => $node instanceof Variable && $node->name === $local) as $variable) {
                        if ($variable instanceof Variable && self::isInside($variable, $method)) {
                            $variable->name = $parameter;

                            $file->markChanged();
                        }
                    }
                }
            }
        }
    }

    /**
     * Whether the method gives back an object of its own class.
     */
    private static function givesItself(ClassMethod|null $method = null): bool
    {
        $type = $method?->returnType;

        return $type instanceof Name && in_array($type->toLowerString(), ['static', 'self'], true);
    }

    /**
     * The parameter names of the class's constructor as the tree holds it; none for a class outside the tree.
     *
     * @param  CodebaseTree  $tree
     * @param  string  $class
     * @return list<string>|null
     */
    private static function constructorParametersOf(CodebaseTree $tree, string $class): array|null
    {
        $constructor = $tree->methodOf($class, '__construct');

        if ($constructor === null) {
            return null;
        }

        return array_values(array_map(RelationApiWriter::parameterName(...), $constructor->params));
    }

    /**
     * Whether the node stands inside the method.
     */
    private static function isInside(Node $node, ClassMethod $method): bool
    {
        $parent = $node->getAttribute('parent');

        while ($parent !== null && $parent !== $method) {
            $parent = $parent->getAttribute('parent');
        }

        return $parent === $method;
    }

    // ----------[ Tests ]----------

    /**
     * A local takes the name of the parameter it fills.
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
                        'A local handed to a constructor takes the parameter\'s name.',
                        new LocalArgumentRenamer(),
                        [
                            'tests/Fixtures/RefactorTools/LocalArgumentRenames/ShelfLabel.php',
                            'tests/Fixtures/RefactorTools/LocalArgumentRenames/ShelfMaker.php',
                        ],
                    ),
                    new ToolFixtureCase(
                        'A local that holds a chain of filters is called filters.',
                        new LocalArgumentRenamer(),
                        [
                            'tests/Fixtures/RefactorTools/LocalArgumentRenames/ShelfFilters.php',
                            'tests/Fixtures/RefactorTools/LocalArgumentRenames/ShelfReader.php',
                        ],
                    ),
                ];
            }
        };
    }
}
