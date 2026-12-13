<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Data;

use Override;
use PhpParser\Node;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassLike;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Tools\Data\BuildableValueWriter;

/**
 * A value class built with ten or more values carries #[Buildable] and is built through its builder(), never with a
 * keyed array of ten or more values handed to ::from().
 *
 * @phpstan-type ClassFact array{type: 'class', name: string, parent: string, isBuildable: bool}
 * @phpstan-type MarkFact array{type: 'mark', name: string}
 * @phpstan-type BuildFact array{type: 'build', name: string, count: int, location: string}
 *
 * @extends CodeValidator<ClassFact|MarkFact|BuildFact>
 */
final readonly class BuildableValueValidator extends CodeValidator
{

    // ----------[ Rule ]----------

    /**
     * The fewest values a build holds before it goes through the class's builder.
     */
    public const int MINIMUM_VALUES = 10;

    /**
     * The attribute that gives a value class its builder.
     */
    public const string ATTRIBUTE = 'App\Engine\Data\Attributes\Buildable';

    /**
     * The attributes that make ::from() read a value under another name than its property.
     */
    private const array NAME_MAPPERS = [
        'MapInputName',
        'MapName',
    ];

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'buildable-values:2';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $facts = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            $name = $class->namespacedName?->toString();
            $parent = $class->extends?->getAttribute('resolvedName', $class->extends)->toString();

            if ($name !== null && $parent !== null) {
                $facts[] = [
                    'type' => 'class',
                    'name' => $name,
                    'parent' => $parent,
                    'isBuildable' => self::fillsByName($class),
                ];
            }
        }

        foreach (NodeIndex::findInstanceOf($file->statements, ClassLike::class) as $class) {
            if (self::isMarked($class) && $class->namespacedName !== null) {
                $facts[] = [
                    'type' => 'mark',
                    'name' => $class->namespacedName->toString(),
                ];
            }
        }

        foreach (NodeIndex::findInstanceOf($file->statements, StaticCall::class) as $call) {
            $count = self::keyedValueCountOf($call);
            $name = $count >= self::MINIMUM_VALUES ? self::classNameOf($call) : null;

            if ($name !== null) {
                $facts[] = [
                    'type' => 'build',
                    'name' => $name,
                    'count' => $count,
                    'location' => "{$file->path}:{$call->getStartLine()}",
                ];
            }
        }

        return $facts;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function validate(array $facts): array
    {
        $all = array_merge([], ...array_values($facts));
        $parents = [];
        $buildable = [];
        $marked = [];

        foreach ($all as $fact) {
            if ($fact['type'] === 'class') {
                $parents[$fact['name']] = $fact['parent'];

                $buildable[$fact['name']] = $fact['isBuildable'];
            }

            if ($fact['type'] === 'mark') {
                $marked[$fact['name']] = true;
            }
        }

        $findings = [];

        foreach ($all as $fact) {
            if ($fact['type'] !== 'build') {
                continue;
            }

            $isValue = HandBuiltValueValidator::isValueClass($fact['name'], $parents) && ($buildable[$fact['name']] ?? false);

            if ($isValue) {
                $state = isset($marked[$fact['name']]) ? 'not through its builder()' : 'and is not #[Buildable]';

                $findings[] = "{$fact['location']}\t{$fact['name']} built with {$fact['count']} values {$state}";
            }
        }

        sort($findings);

        return $findings;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Build it through its builder. Fix them all with php tools/refactor buildable-values data-builder --apply';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fixingTool(): RefactorTool
    {
        return new BuildableValueWriter();
    }

    /**
     * How many values a ::from() call hands over in one array keyed by names; zero for any other call.
     */
    public static function keyedValueCountOf(StaticCall $call): int
    {
        $isFrom = $call->name instanceof Identifier && $call->name->toString() === 'from' && count($call->args) === 1;
        $array = $isFrom ? ($call->args[0]->value ?? null) : null;

        if (! $array instanceof Array_) {
            return 0;
        }

        foreach ($array->items as $item) {
            if (! $item->key instanceof String_ || $item->unpack || $item->byRef) {
                return 0;
            }
        }

        return count($array->items);
    }

    /**
     * The full name of the class the call builds, self and static read as the class around it; none for parent.
     */
    public static function classNameOf(StaticCall $call): string|null
    {
        if (! $call->class instanceof Name) {
            return null;
        }

        $name = strtolower($call->class->toString());

        return match ($name) {
            'parent' => null,
            'self', 'static' => self::classAround($call),
            default => $call->class->getAttribute('resolvedName', $call->class)->toString(),
        };
    }

    /**
     * Whether ::from() fills the class's values by their property names: every constructor value a public property,
     * and no input name mapper on the class or a value.
     */
    public static function fillsByName(Class_ $class): bool
    {
        $constructor = $class->getMethod('__construct');

        if ($constructor === null || self::holdsNameMapper($class->attrGroups)) {
            return false;
        }

        foreach ($constructor->params as $parameter) {
            if (! $parameter->isPublic() || ! $parameter->isPromoted() || self::holdsNameMapper($parameter->attrGroups)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Whether one of the attribute groups holds an input name mapper.
     *
     * @param  array<Node\AttributeGroup>  $groups
     * @return bool
     */
    private static function holdsNameMapper(array $groups): bool
    {
        foreach ($groups as $group) {
            foreach ($group->attrs as $attribute) {
                if (in_array($attribute->name->getLast(), self::NAME_MAPPERS, true)) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Whether the class carries #[Buildable].
     */
    public static function isMarked(ClassLike $class): bool
    {
        foreach ($class->attrGroups as $group) {
            foreach ($group->attrs as $attribute) {
                if ($attribute->name->getAttribute('resolvedName', $attribute->name)->toString() === self::ATTRIBUTE) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * The full name of the class the node stands in; none outside a named class.
     */
    private static function classAround(Node $node): string|null
    {
        for ($parent = $node->getAttribute('parent'); $parent instanceof Node; $parent = $parent->getAttribute('parent')) {
            if ($parent instanceof Class_) {
                return $parent->namespacedName?->toString();
            }
        }

        return null;
    }

    // ----------[ Tests ]----------

    /**
     * A build of ten values of a class without #[Buildable], and one of a marked class past its builder, are found;
     * a build of fewer values passes.
     */
    #[Override]
    public function tests(): CodeValidatorTestCase
    {
        return new class($this) extends CodeValidatorTestCase
        {
            /**
             * @return list<FixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                return [
                    new FixtureCase(
                        'a large build of an unmarked class and one past a builder are found, a small build passes',
                        [
                            'tests/Fixtures/BuildableValues',
                        ],
                        [
                            "tests/Fixtures/BuildableValues/Shelf.php:17\tTests\\Fixtures\\BuildableValues\\BookData built with 10 values and is not #[Buildable]",
                            "tests/Fixtures/BuildableValues/Shelf.php:36\tTests\\Fixtures\\BuildableValues\\CoverData built with 10 values not through its builder()",
                        ],
                    ),
                ];
            }
        };
    }
}
