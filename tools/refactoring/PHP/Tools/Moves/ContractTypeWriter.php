<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Moves;

use App\Engine\Options\Option;
use InvalidArgumentException;
use Override;
use PhpParser\Node;
use PhpParser\Node\Attribute;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\UseItem;
use Spatie\LaravelData\Attributes\FromContainer;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tools\Refactoring\PHP\Steps\UnusedImportDropper;
use Tools\Refactoring\PHP\Support\ArgumentReceiver;
use Tools\Refactoring\PHP\Support\ClassNameText;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\TreeFile;

/**
 * Points every file that uses a class only as a type, in a parameter, a property or a return, or in the domain(...) of a
 * test, at a contract of the same short name the class fills in, by importing the contract in its place. A file that
 * uses the class any other way, such as with new, is left as it is. Takes the class and the contract: contract-types <Class> <Contract>.
 */
final class ContractTypeWriter extends RefactorTool implements ArgumentReceiver
{
    /**
     * The nodes a name stands in when it names a type.
     */
    private const array TYPE_HOLDERS = [
        Node\Param::class,
        Node\Stmt\Property::class,
        Node\Stmt\ClassMethod::class,
        Node\Stmt\Function_::class,
        Node\NullableType::class,
        Node\UnionType::class,
        Node\IntersectionType::class,
    ];

    /**
     * The methods that make what a class name names, from the container.
     */
    private const array MAKING_METHODS = ['domain', 'make'];

    public function __construct(private readonly string $class, private readonly string $contract) {}

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function fromArguments(array $arguments): static
    {
        $refusal = new InvalidArgumentException('Name the class and the contract that takes its place.');
        $class = Option::fromArraysValue($arguments, 0)->getOrThrow($refusal);
        $contract = Option::fromArraysValue($arguments, 1)->getOrThrow($refusal);

        return new self(ltrim($class, '\\'), ltrim($contract, '\\'));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->hasCustomName() ? $this->nameContract(...) : $this->importContract(...),
            UnusedImportDropper::class,
        ];
    }

    /**
     * Whether the contract has another short name than the class, so a file can name both.
     */
    private function hasCustomName(): bool
    {
        return ClassNameText::shortName($this->class) !== ClassNameText::shortName($this->contract);
    }

    /**
     * Names the contract wherever the class stands as a type, also in a file that makes the class.
     */
    private function nameContract(CodebaseTree $tree): void
    {
        $contractName = ClassNameText::shortName($this->contract);

        foreach ($tree->files([ClassNameText::shortName($this->class)]) as $file) {
            $names = array_filter($file->nodesOf(Name::class), $this->isNameOfClass(...));

            foreach (array_filter($names, self::namesType(...)) as $name) {
                $file->replace($name, new Name($contractName));

                $file->import($this->contract);
            }
        }
    }

    /**
     * Imports the contract in place of the class in each file that uses the class only as a type.
     */
    private function importContract(CodebaseTree $tree): void
    {
        $shortName = ClassNameText::shortName($this->class);

        foreach ($tree->files([$shortName]) as $file) {
            $imports = array_filter($file->nodesOf(UseItem::class), $this->isImportOfClass(...));

            if ($imports === [] || ! $this->usesClassOnlyAsType($file)) {
                continue;
            }

            foreach ($imports as $import) {
                $file->replace($import->name, new Name($this->contract));
            }
        }
    }

    /**
     * Whether every name of the class in the file, apart from its import, names a type.
     */
    private function usesClassOnlyAsType(TreeFile $file): bool
    {
        $names = array_filter($file->nodesOf(Name::class), $this->isNameOfClass(...));

        return array_all($names, self::namesType(...));
    }

    /**
     * Whether the import is the import of the class.
     */
    private function isImportOfClass(UseItem $import): bool
    {
        return $import->name->toString() === $this->class;
    }

    /**
     * Whether the name is a name of the class outside its import.
     */
    private function isNameOfClass(Name $name): bool
    {
        $isOutsideImport = ! $name->getAttribute('parent') instanceof UseItem;

        return $isOutsideImport && CodebaseTree::resolvedNameOf($name) === $this->class;
    }

    /**
     * Whether the name stands in a parameter, a property or a return as its type, or names what the container makes, for
     * a test, a call of make(...) or a property filled from it.
     */
    private static function namesType(Name $name): bool
    {
        $holder = $name->getAttribute('parent');

        if ($holder instanceof ClassConstFetch) {
            $asker = $holder->getAttribute('parent')?->getAttribute('parent');

            return match (true) {
                $asker instanceof MethodCall && $asker->name instanceof Identifier => in_array(
                    $asker->name->toString(),
                    self::MAKING_METHODS,
                    true,
                ),
                $asker instanceof Attribute => $asker->name->getLast() === class_basename(FromContainer::class),
                default => false,
            };
        }

        return array_any(self::TYPE_HOLDERS, static fn (string $type): bool => $holder instanceof $type);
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
                        'A file that takes the class only as a type imports its contract; one that makes the class is left.',
                        new ContractTypeWriter(
                            'Tests\Fixtures\RefactorTools\ContractTypes\Shelf',
                            'Tests\Fixtures\RefactorTools\ContractTypes\Contracts\Shelf',
                        ),
                        [
                            'tests/Fixtures/RefactorTools/ContractTypes/Reader.php',
                            'tests/Fixtures/RefactorTools/ContractTypes/Maker.php',
                        ],
                    ),
                    new ToolFixtureCase(
                        'A contract with a name of its own takes the place of the class as a type, also where the class is made.',
                        new ContractTypeWriter(
                            'Tests\Fixtures\RefactorTools\ContractTypes\Shelf',
                            'Tests\Fixtures\RefactorTools\ContractTypes\Contracts\BookHolder',
                        ),
                        ['tests/Fixtures/RefactorTools/ContractTypes/Opener.php'],
                    ),
                ];
            }
        };
    }
}
