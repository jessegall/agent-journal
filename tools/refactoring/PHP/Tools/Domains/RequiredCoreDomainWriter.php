<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Domains;

use Override;
use PhpParser\Node\Arg;
use PhpParser\Node\ArrayItem;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Support\DomainDependencyReader;
use Tests\Architecture\Validators\Domains\OptionalCoreDomainValidator;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;

/**
 * Fixes what OptionalCoreDomainValidator finds: moves each core domain a domain lists under optional to its required
 * domains, and takes every #[RequiresOptionalDomain] for a core domain off the classes that carry it. Takes no arguments.
 */
final class RequiredCoreDomainWriter extends RefactorTool
{

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->requireCoreDomains(...),
            $this->dropCoreMarks(...),
        ];
    }

    /**
     * Moves the core domains out of each declaration's optional domains into its required ones.
     */
    private function requireCoreDomains(CodebaseTree $tree): void
    {
        foreach ($tree->files(['DependencyDeclaration']) as $file) {
            foreach ($file->nodesOf(New_::class) as $declaration) {
                if (self::isDeclaration($declaration) && self::moveCoreDomains($declaration)) {
                    $file->markChanged();
                }
            }
        }
    }

    /**
     * Takes each mark for a core domain off the classes, and the attribute group it leaves empty.
     */
    private function dropCoreMarks(CodebaseTree $tree): void
    {
        foreach ($tree->files(['RequiresOptionalDomain']) as $file) {
            foreach ($file->nodesOf(Class_::class) as $class) {
                if (self::dropMarksOf($class)) {
                    $file->markChanged();
                }
            }
        }
    }

    /**
     * Whether the expression makes a DependencyDeclaration.
     */
    private static function isDeclaration(New_ $new): bool
    {
        return $new->class instanceof Name && $new->class->getLast() === 'DependencyDeclaration';
    }

    /**
     * Moves the core domains of the declaration's optional list to its required list; whether it moved any.
     */
    private static function moveCoreDomains(New_ $declaration): bool
    {
        $optional = self::listOf($declaration, 'optional');

        if ($optional === null) {
            return false;
        }

        $core = array_values(array_filter($optional->items, self::namesCoreDomain(...)));

        if ($core === []) {
            return false;
        }

        $optional->items = array_values(array_filter($optional->items, static fn (ArrayItem $item): bool => ! in_array($item, $core, true)));

        $required = self::listOf($declaration, 'required') ?? self::addList($declaration, 'required');

        array_push($required->items, ...$core);

        if ($optional->items === []) {
            $declaration->args = array_values(array_filter($declaration->args, static fn ($argument): bool => ! self::isNamed($argument, 'optional')));
        }

        return true;
    }

    /**
     * The list a named argument of the declaration gives, or null when it has none.
     */
    private static function listOf(New_ $declaration, string $name): Array_|null
    {
        foreach ($declaration->args as $argument) {
            if (self::isNamed($argument, $name) && $argument->value instanceof Array_) {
                return $argument->value;
            }
        }

        return null;
    }

    /**
     * Adds an empty named list to the declaration, first among its arguments, and gives it back.
     */
    private static function addList(New_ $declaration, string $name): Array_
    {
        $list = new Array_([], ['kind' => Array_::KIND_SHORT]);

        array_unshift($declaration->args, new Arg($list, name: new Identifier($name)));

        return $list;
    }

    /**
     * Whether the argument is the named one.
     *
     * @param  mixed  $argument
     * @param  string  $name
     * @return bool
     *
     * @phpstan-assert-if-true Arg $argument
     */
    private static function isNamed(mixed $argument, string $name): bool
    {
        return $argument instanceof Arg && $argument->name?->toString() === $name;
    }

    /**
     * Whether the list item names the domain class of a core domain.
     */
    private static function namesCoreDomain(ArrayItem $item): bool
    {
        return $item->value instanceof ClassConstFetch
            && OptionalCoreDomainValidator::isCore(DomainDependencyReader::classNamedBy($item->value));
    }

    /**
     * Takes the class's marks for a core domain off; whether it took any.
     */
    private static function dropMarksOf(Class_ $class): bool
    {
        $dropped = false;

        foreach ($class->attrGroups as $index => $group) {
            foreach ($group->attrs as $position => $attribute) {
                $first = $attribute->args[0]->value ?? null;

                $isCoreMark = $attribute->name->getLast() === 'RequiresOptionalDomain'
                    && $first instanceof ClassConstFetch
                    && OptionalCoreDomainValidator::isCore(DomainDependencyReader::classNamedBy($first));

                if ($isCoreMark) {
                    unset($group->attrs[$position]);

                    $dropped = true;
                }
            }

            $group->attrs = array_values($group->attrs);

            if ($group->attrs === []) {
                unset($class->attrGroups[$index]);
            }
        }

        $class->attrGroups = array_values($class->attrGroups);

        return $dropped;
    }

    // ----------[ Tests ]----------

    /**
     * A core domain listed as optional moves to the required domains and its marks go.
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
                        'A core domain under optional moves to required, and its marks on classes go.',
                        new RequiredCoreDomainWriter(),
                        [
                            'tests/Fixtures/RefactorTools/OptionalCoreDomains/LanternsDomain.php',
                        ],
                    ),
                ];
            }
        };
    }
}
