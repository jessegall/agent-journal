<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Data;

use Override;
use PhpParser\Modifiers;
use PhpParser\Node;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Name;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassLike;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\ProjectNameReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Tools\Data\ValueFromWriter;

/**
 * A Data, Dto or Resource is built with ::from(), never by hand with new outside its own class. A class whose values
 * ::from() would treat otherwise than its constructor, one with a cast or an input name mapper, is left out.
 *
 * @phpstan-type ClassFact array{type: 'class', name: string, parent: string, isBuildable: bool}
 * @phpstan-type NewFact array{type: 'new', name: string, within: string, location: string}
 *
 * @extends CodeValidator<ClassFact|NewFact>
 */
final readonly class HandBuiltValueValidator extends CodeValidator
{
    /**
     * The bases a value class stands on.
     */
    public const array BASES = [
        'App\\Engine\\Data\\JournalData',
        'App\\Engine\\Data\\JournalDto',
        'App\\Engine\\Data\\JournalResource',
        'Spatie\\LaravelData\\Data',
        'Spatie\\LaravelData\\Dto',
        'Spatie\\LaravelData\\Resource',
    ];

    /**
     * The bases of the values that never leave the server, which are built with new.
     */
    private const array DTO_BASES = ['App\\Engine\\Data\\JournalDto', 'Spatie\\LaravelData\\Dto'];

    /**
     * The attributes that make ::from() treat a value otherwise than the constructor does.
     */
    private const array TRANSFORMING_ATTRIBUTES = ['WithCast', 'WithCastAndTransformer', 'MapInputName', 'MapName'];

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'hand-built-value:2';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $path = ProjectNameReader::projectPath($file->path, base_path());

        return [...self::classFactsIn($file->statements), ...self::newFactsIn($file->statements, $path)];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function validate(array $facts): array
    {
        $findings = [];

        foreach (self::handBuiltOf(array_merge([], ...array_values($facts))) as $new) {
            $findings[] = "{$new['location']}\tnew {$new['name']}(...) instead of ::from()";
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
        return 'Build the value class with ::from(). Fix them all with php tools/refactor value-from --apply';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fixingTool(): RefactorTool
    {
        return new ValueFromWriter();
    }

    /**
     * The news among the facts that build a buildable value class outside its own class.
     *
     * @param  list<ClassFact|NewFact>  $facts
     * @return list<NewFact>
     */
    public static function handBuiltOf(array $facts): array
    {
        $parents = [];
        $buildable = [];
        $news = [];

        foreach ($facts as $fact) {
            if ($fact['type'] === 'class') {
                $parents[$fact['name']] = $fact['parent'];

                $buildable[$fact['name']] = $fact['isBuildable'];
            } else {
                $news[] = $fact;
            }
        }

        $found = [];

        foreach ($news as $new) {
            $isValue = self::isBuiltWithFrom($new['name'], $parents);

            if ($isValue && ($buildable[$new['name']] ?? false) && $new['within'] !== $new['name']) {
                $found[] = $new;
            }
        }

        return $found;
    }

    /**
     * Each class's name, parent and whether ::from() builds it as its constructor does.
     *
     * @param  array<Node>  $statements
     * @return list<ClassFact>
     */
    public static function classFactsIn(array $statements): array
    {
        $facts = [];

        foreach (NodeIndex::findInstanceOf($statements, Class_::class) as $class) {
            $name = $class->namespacedName?->toString();
            $parent = $class->extends?->getAttribute('resolvedName', $class->extends)->toString();

            if ($name !== null && $parent !== null) {
                $facts[] = [
                    'type' => 'class',
                    'name' => $name,
                    'parent' => $parent,
                    'isBuildable' => self::isBuildable($class),
                ];
            }
        }

        return $facts;
    }

    /**
     * Each new of a named class, with the class it stands in.
     *
     * @param  array<Node>  $statements
     * @param  string  $path
     * @return list<NewFact>
     */
    public static function newFactsIn(array $statements, string $path): array
    {
        $facts = [];

        foreach (NodeIndex::findInstanceOf($statements, New_::class) as $new) {
            $isNamed = $new->class instanceof Name && ! in_array(strtolower($new->class->toString()), [
                'self',
                'static',
                'parent',
            ], true);

            $spreads = array_filter(
                $new->args,
                static fn (Node $argument): bool => $argument instanceof Node\Arg && $argument->unpack,
            ) !== [];

            if (
                $isNamed
                && ! $spreads
                && ! $new->isPartialFunctionApplication()
                && ! self::isInConstantExpression($new)
            ) {
                $name = $new->class->getAttribute('resolvedName', $new->class)->toString();

                $facts[] = [
                    'type' => 'new',
                    'name' => $name,
                    'within' => self::classAround($new),
                    'location' => "{$path}:{$new->getStartLine()}",
                ];
            }
        }

        return $facts;
    }

    /**
     * Whether the class stands on a value class base, through its parents.
     *
     * @param  string  $name
     * @param  array<string, string>  $parents
     * @return bool
     */
    public static function isValueClass(string $name, array $parents): bool
    {
        return self::standsOn($name, $parents, self::BASES);
    }

    /**
     * Whether the class is a value class built with ::from(): a Data or a Resource, never a Dto.
     *
     * @param  string  $name
     * @param  array<string, string>  $parents
     * @return bool
     */
    public static function isBuiltWithFrom(string $name, array $parents): bool
    {
        return self::isValueClass($name, $parents) && ! self::isDto($name, $parents);
    }

    /**
     * Whether the class is a Dto, whose values never leave the server.
     *
     * @param  string  $name
     * @param  array<string, string>  $parents
     * @return bool
     */
    public static function isDto(string $name, array $parents): bool
    {
        return self::standsOn($name, $parents, self::DTO_BASES);
    }

    /**
     * Whether the new stands where PHP takes no call: a default value, a constant or an attribute.
     */
    public static function isInConstantExpression(New_ $new): bool
    {
        for ($parent = $new->getAttribute('parent'); $parent instanceof Node; $parent = $parent->getAttribute('parent')) {
            if (
                $parent instanceof Param
                || $parent instanceof Node\Const_
                || $parent instanceof Node\PropertyItem
                || $parent instanceof Node\Attribute
            ) {
                return true;
            }

            if ($parent instanceof Node\Stmt) {
                return false;
            }
        }

        return false;
    }

    /**
     * Whether the class extends one of the bases, through its parents.
     *
     * @param  string  $name
     * @param  array<string, string>  $parents
     * @param  list<string>  $bases
     * @return bool
     */
    private static function standsOn(string $name, array $parents, array $bases): bool
    {
        for ($class = $name, $depth = 0; isset($parents[$class]) && $depth < 10; $class = $parents[$class], $depth++) {
            if (in_array($parents[$class], $bases, true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Whether ::from() builds the class as its constructor does: every constructor parameter a public property, no
     * input name mapper on the class and no cast or mapper on a parameter.
     */
    private static function isBuildable(Class_ $class): bool
    {
        $constructor = $class->getMethod('__construct');

        if ($constructor === null || self::holdsAny($class->attrGroups)) {
            return false;
        }

        foreach ($constructor->params as $parameter) {
            $isPublicProperty = ($parameter->flags & Modifiers::PUBLIC) !== 0;

            if (! $isPublicProperty || self::holdsAny($parameter->attrGroups)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Whether the attribute groups hold an attribute that transforms a value on its way in.
     *
     * @param  array<Node\AttributeGroup>  $groups
     * @return bool
     */
    private static function holdsAny(array $groups): bool
    {
        foreach ($groups as $group) {
            foreach ($group->attrs as $attribute) {
                if (in_array($attribute->name->getLast(), self::TRANSFORMING_ATTRIBUTES, true)) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * The full name of the class the node stands in; empty outside a class.
     */
    public static function classAround(Node $node): string
    {
        for ($parent = $node->getAttribute('parent'); $parent instanceof Node; $parent = $parent->getAttribute('parent')) {
            if ($parent instanceof ClassLike) {
                return $parent->namespacedName?->toString() ?? '';
            }
        }

        return '';
    }

    /**
     * The constructor parameter names of the class, in order.
     *
     * @param  Class_  $class
     * @return list<string>
     */
    public static function parameterNamesOf(Class_ $class): array
    {
        $names = [];

        foreach ($class->getMethod('__construct')->params ?? [] as $parameter) {
            $names[] = self::nameOf($parameter);
        }

        return $names;
    }

    /**
     * The parameter's name without its dollar sign.
     */
    private static function nameOf(Param $parameter): string
    {
        if ($parameter->var instanceof Node\Expr\Variable && is_string($parameter->var->name)) {
            return $parameter->var->name;
        }

        return '';
    }

    // ----------[ Tests ]----------

    /**
     * A value class built with new outside its class is found; one built inside its class, one with a cast, or any
     * other class, passes.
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
                        'a value class built with new outside its class is found',
                        ['tests/Fixtures/HandBuiltValues'],
                        [
                            "tests/Fixtures/HandBuiltValues/Labels.php:56\tnew Tests\\Fixtures\\HandBuiltValues\\LabelData(...) instead of ::from()",
                            "tests/Fixtures/HandBuiltValues/Labels.php:57\tnew Tests\\Fixtures\\HandBuiltValues\\LabelData(...) instead of ::from()",
                        ],
                    ),
                ];
            }
        };
    }
}
