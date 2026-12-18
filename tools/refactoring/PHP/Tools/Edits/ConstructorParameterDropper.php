<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Edits;

use Override;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tools\Refactoring\PHP\Steps\UnusedImportDropper;
use Tools\Refactoring\PHP\Support\ArgumentReceiver;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\ConstructorParameterRemover;
use Tools\Refactoring\PHP\Support\RefactorTool;

/**
 * Takes each listed parameter, given as Class::parameter, out of its class's constructor, with its argument wherever the
 * class is built or stands as an attribute.
 */
final class ConstructorParameterDropper extends RefactorTool implements ArgumentReceiver
{

    // ----------[ Steps ]----------

    /**
     * @param  list<array{string, string}>  $parameters  each parameter's class, by its short name, and its own name
     */
    public function __construct(private readonly array $parameters) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function fromArguments(array $arguments): static
    {
        return new self(self::parametersIn($arguments));
    }

    /**
     * The class and the name of each parameter given as Class::parameter.
     *
     * @param  list<string>  $arguments
     * @return list<array{string, string}>
     */
    public static function parametersIn(array $arguments): array
    {
        $parameters = [];

        foreach ($arguments as $argument) {
            [$class, $parameter] = explode('::', trim($argument), 2);

            $parameters[] = [
                $class,
                $parameter,
            ];
        }

        return $parameters;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->dropParameters(...),
            UnusedImportDropper::class,
        ];
    }

    /**
     * Takes out every listed parameter.
     */
    private function dropParameters(CodebaseTree $tree): void
    {
        foreach ($this->parameters as [$class, $parameter]) {
            ConstructorParameterRemover::remove($tree, $class, $parameter);
        }
    }

    // ----------[ Tests ]----------

    /**
     * Its own tests, for what its fixtures cannot say.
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
                        'a parameter goes with its argument at a new and at an attribute; the other arguments stay',
                        ConstructorParameterDropper::fromArguments(['ShelfLabel::isBroad']),
                        [
                            'tests/Fixtures/RefactorTools/ConstructorParameters/ShelfLabel.php',
                            'tests/Fixtures/RefactorTools/ConstructorParameters/LabelledShelf.php',
                        ],
                    ),
                ];
            }
        };
    }
}
