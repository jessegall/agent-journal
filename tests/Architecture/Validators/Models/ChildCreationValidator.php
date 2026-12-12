<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Models;

use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\RelationApiWriter;
use Tools\Refactoring\PHP\Tools\Models\RelationApi;

/**
 * A child model created anywhere but its parent's generated create method: a Child::create(...) call outside the
 * generated relation traits. Facts are "child<TAB>class" for each child model and "call<TAB>class<TAB>place" for
 * each create call outside a generated trait; each fault is "place<TAB>Child::create".
 *
 * @extends ArchitectureValidator<string>
 */
final readonly class ChildCreationValidator extends ArchitectureValidator
{
    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'child-creation:1';
    }

    public function collect(ParsedFile $file): array
    {
        $facts = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            $parent = $class->extends === null ? '' : self::fullNameOf($class->extends);

            if ($parent === RelationApiWriter::CHILD_BASE) {
                $facts[] = "child\t".($class->namespacedName?->toString() ?? '');
            }
        }

        if (str_contains($file->code, RelationApiWriter::GENERATED_MARK)) {
            return $facts;
        }

        foreach (NodeIndex::findInstanceOf($file->statements, StaticCall::class) as $call) {
            $isCreate = $call->name instanceof Identifier && $call->name->name === 'create';

            if ($isCreate && $call->class instanceof Name) {
                $facts[] = "call\t".self::fullNameOf($call->class)."\t{$file->path}:{$call->getStartLine()}";
            }
        }

        return $facts;
    }

    public function validate(array $facts): array
    {
        $children = [];
        $calls = [];

        $lines = array_merge([], ...array_values($facts));

        foreach ($lines as $fact) {
            $segments = explode("\t", $fact);

            if ($segments[0] === 'child') {
                $children[$segments[1]] = true;
            } else {
                $calls[] = $segments;
            }
        }

        $faults = [];

        foreach ($calls as [, $class, $location]) {
            if (isset($children[$class])) {
                $faults[] = "{$location}\t{$class}::create";
            }
        }

        return $faults;
    }

    public function message(): string
    {
        return 'Create a child through its parent: $parent->create<Child>(...), generated from the relation. Fix them '
            .'all with php tools/refactor relation-api --apply';
    }

    public function fixingTool(): RefactorTool
    {
        return new RelationApi();
    }

    /**
     * The full name a name in the code stands for.
     */
    private static function fullNameOf(Name $name): string
    {
        $resolved = $name->getAttribute('resolvedName', $name);

        return $resolved instanceof Name ? $resolved->toString() : $name->toString();
    }

    // ----------[ Tests ]----------

    /**
     * Every child model is created through its parent's generated create method.
     */
    public function tests(): ArchitectureValidatorTestCase
    {
        return new class($this) extends ArchitectureValidatorTestCase
        {
            /**
             * @return list<FixtureCase>
             */
            public function fixtures(): array
            {
                return [
                    new FixtureCase(
                        'a child created outside its parent\'s generated trait is found; a root or the trait is not',
                        ['tests/Fixtures/ChildCreation'],
                        ["tests/Fixtures/ChildCreation/Library.php:11\tTests\\Fixtures\\ChildCreation\\Book::create"],
                    ),
                ];
            }
        };
    }
}
