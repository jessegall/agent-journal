<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Steps;

use Override;
use PhpParser\Node;
use PhpParser\Node\Attribute;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\UseItem;
use Spatie\LaravelData\Attributes\FromContainer;
use Tools\Refactoring\PHP\Support\ClassNameText;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorStep;
use Tools\Refactoring\PHP\Support\TreeFile;

/**
 * Names a contract in place of the class that fills it in, in each file that uses the class only as a type: in a
 * parameter, a property or a return, or in what the container makes.
 */
final readonly class ContractTypesStep implements RefactorStep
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

    /**
     * @param  string  $class
     * @param  string  $contract
     * @param  bool  $hasTests  whether the tests name the contract too
     */
    public function __construct(private string $class, private string $contract, private bool $hasTests = true) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function __invoke(CodebaseTree $tree): void
    {
        if ($this->hasCustomName()) {
            $this->nameContract($tree);

            return;
        }

        $this->importContract($tree);
    }

    /**
     * The files that name the class, without the tests when those keep it.
     *
     * @param  CodebaseTree  $tree
     * @return list<TreeFile>
     */
    private function filesNamingClass(CodebaseTree $tree): array
    {
        $files = iterator_to_array($tree->files([ClassNameText::shortName($this->class)]), false);

        return array_values(array_filter($files, $this->takesContract(...)));
    }

    /**
     * Whether the file takes the contract: it is no test, or the tests take it too.
     */
    private function takesContract(TreeFile $file): bool
    {
        return $this->hasTests || ! $file->isTest();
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

        foreach ($this->filesNamingClass($tree) as $file) {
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
        foreach ($this->filesNamingClass($tree) as $file) {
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
}
