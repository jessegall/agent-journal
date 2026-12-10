<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools;

use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\Enum_;
use PhpParser\Node\Stmt\Interface_;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tools\Refactoring\PHP\Steps\DropUnusedImports;
use Tools\Refactoring\PHP\Support\ClassNameText;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\TakesArguments;

/**
 * Takes an interface off every class, enum and interface that implements or extends it, and the imports left unused:
 *
 *   php tools/refactor remove-interface App\\Some\\Contract [--apply]
 */
final class RemoveInterface extends RefactorTool implements TakesArguments
{
    // ----------[ Steps ]----------

    /**
     * @param  list<string>  $interfaces  the interfaces to take off
     */
    public function __construct(private readonly array $interfaces) {}

    public static function fromArguments(array $arguments): static
    {
        $interfaces = array_map(static fn (string $argument) => ltrim(trim($argument), '\\'), $arguments);

        return new self(array_values(array_filter($interfaces)));
    }

    protected function steps(): array
    {
        return [
            $this->removeInterfaces(...),
            DropUnusedImports::class,
        ];
    }

    private function removeInterfaces(CodebaseTree $tree): void
    {
        foreach ($this->interfaces as $interface) {
            $short = ClassNameText::shortName($interface);

            foreach ([Class_::class, Enum_::class, Interface_::class] as $type) {
                foreach ($tree->nodesOf($type, $short) as [$file, $declaration]) {
                    if (self::takeOff($declaration, $interface)) {
                        $file->markChanged();
                    }
                }
            }
        }
    }

    /**
     * Takes the interface off the declaration's implements or extends list; whether it named it.
     */
    private static function takeOff(Class_|Enum_|Interface_ $declaration, string $interface): bool
    {
        $isOther = static fn (Name $name) => CodebaseTree::resolvedNameOf($name) !== $interface;

        if ($declaration instanceof Interface_) {
            $kept = array_values(array_filter($declaration->extends, $isOther));
            $isNamed = count($kept) !== count($declaration->extends);
            $declaration->extends = $kept;

            return $isNamed;
        }

        $kept = array_values(array_filter($declaration->implements, $isOther));
        $isNamed = count($kept) !== count($declaration->implements);
        $declaration->implements = $kept;

        return $isNamed;
    }

    // ----------[ Tests ]----------

    /**
     * The tool on a class implementing the interface beside another one.
     */
    public static function tests(): RefactorToolTestCase
    {
        return new class extends RefactorToolTestCase
        {
            /**
             * @return list<ToolFixtureCase>
             */
            public function fixtures(): array
            {
                return [
                    new ToolFixtureCase(
                        'the interface and its import go, and the other interface stays',
                        RemoveInterface::fromArguments(['Tests\\Fixtures\\RefactorTools\\RemoveInterface\\Support\\Dropped']),
                        ['tests/Fixtures/RefactorTools/RemoveInterface/Crate.php'],
                    ),
                ];
            }
        };
    }
}
