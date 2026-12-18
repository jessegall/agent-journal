<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Edits;

use Override;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\TraitUse;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tools\Refactoring\PHP\Support\ArgumentReceiver;
use Tools\Refactoring\PHP\Support\ClassNameText;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\TypeFamilyIndex;

/**
 * Gives each named class a trait, with its import; a class that has the trait already is left:
 *
 *   php tools/refactor add-trait App\\Some\\DoesWork App\\Some\\Worker App\\Some\\Helper [--apply]
 */
final class TraitAdder extends RefactorTool implements ArgumentReceiver
{

    // ----------[ Steps ]----------

    /**
     * @param  string  $trait
     * @param  list<string>  $classes
     */
    public function __construct(private readonly string $trait, private readonly array $classes) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function fromArguments(array $arguments): static
    {
        $names = array_map(static fn (string $argument): string => ltrim(trim($argument), '\\'), $arguments);

        return new self($names[0], array_slice($names, 1));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->addTrait(...),
        ];
    }

    /**
     * Puts the trait first in each class that does not use it yet.
     */
    private function addTrait(CodebaseTree $tree): void
    {
        $types = new TypeFamilyIndex($tree);

        foreach ($this->classes as $name) {
            $class = $tree->classDeclaration($name);
            $file = $tree->declaringFileOf($name);

            if ($class === null || $file === null) {
                fwrite(STDERR, "by hand: {$name} is no class of the project\n");

                continue;
            }

            if ($types->isBelow($name, $this->trait)) {
                continue;
            }

            $traitName = new Name(ClassNameText::shortName($this->trait));

            array_unshift($class->stmts, new TraitUse([$traitName]));

            $file->import($this->trait);

            $file->markChanged();
        }
    }

    // ----------[ Tests ]----------

    /**
     * The tool on a class without the trait and one that has it.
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
                $namespace = 'Tests\\Fixtures\\RefactorTools\\AddTrait';

                return [
                    new ToolFixtureCase(
                        'a class without the trait gets it with its import, and one that has it is left',
                        TraitAdder::fromArguments([
                            "{$namespace}\\Concerns\\RingsBell",
                            "{$namespace}\\Door",
                            "{$namespace}\\Gate",
                        ]),
                        [
                            'tests/Fixtures/RefactorTools/AddTrait/Concerns/RingsBell.php',
                            'tests/Fixtures/RefactorTools/AddTrait/Door.php',
                            'tests/Fixtures/RefactorTools/AddTrait/Gate.php',
                        ],
                    ),
                ];
            }
        };
    }
}
