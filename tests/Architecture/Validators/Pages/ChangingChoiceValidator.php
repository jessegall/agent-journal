<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Pages;

use App\Http\Attributes\ChangedBy;
use Override;
use PhpParser\Node;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\Property;
use PhpParser\Node\Stmt\Trait_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorRegistry;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * A page value that reaches a class marked #[ChangedBy] is a LiveProp that names that event group where it is declared.
 *
 * @phpstan-type Fact array{class: string, types: list<string>, marks: list<string>, values: list<array{
 *     property: string, types: list<string>, signals: list<string>, isLive: bool}>}
 *
 * @extends CodeValidator<Fact>
 */
final readonly class ChangingChoiceValidator extends CodeValidator
{
    /**
     * The types of a property that make it a value of a page, a layout, a card or a dialog.
     */
    private const array PAGE_VALUE_TYPES = [
        'AlwaysProp',
        'ClosureLazy',
        'DeferProp',
        'LiveProp',
        'OnceProp',
        'OptionalProp',
        'ScrollProp',
    ];

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'changing-choices-1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $facts = [];
        $declared = [
            ...NodeIndex::findInstanceOf($file->statements, Class_::class),
            ...NodeIndex::findInstanceOf($file->statements, Trait_::class),
        ];

        foreach ($declared as $class) {
            if ($class->namespacedName !== null) {
                $facts[] = self::factOf($class, $file);
            }
        }

        return $facts;
    }

    /**
     * @param  array<string, list<Fact>>  $facts
     * @return list<string>
     */
    #[Override]
    public function validate(array $facts): array
    {
        $classes = array_column(array_merge([], ...array_values($facts)), null, 'class');
        $faults = [];

        foreach ($classes as $class => $fact) {
            foreach ($fact['values'] as $value) {
                foreach (self::groupsReachedBy($value['types'], $classes) as $group) {
                    if (! $value['isLive'] || ! in_array($group, $value['signals'], true)) {
                        $faults[] = "{$class}::\${$value['property']} holds choices that {$group} changes";
                    }
                }
            }
        }

        sort($faults);

        return $faults;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Type the value LiveProp and name the event group of the #[ChangedBy] class it holds where it is declared.';
    }

    /**
     * What the class holds, the groups that change it and its page values.
     *
     * @param  ClassLike  $class
     * @param  ParsedFile  $file
     * @return Fact
     */
    private static function factOf(ClassLike $class, ParsedFile $file): array
    {
        $types = [];
        $values = [];
        $constructor = $class->getMethod('__construct');
        $held = [...($constructor->params ?? []), ...$class->getProperties()];

        if ($constructor !== null) {
            $types = self::documentedTypesOf($constructor, $file);
        }

        foreach ($held as $property) {
            $named = [...self::typesOf($property, $file)];
            array_push($types, ...$named);

            if ($property instanceof Property && self::isPageValue($property)) {
                $values[] = [
                    'property' => $property->props[0]->name->toString(),
                    'types' => $named,
                    'signals' => self::classConstantsIn([...$property->attrGroups, ...$property->hooks]),
                    'isLive' => in_array('LiveProp', self::lastNamesOf($property), true),
                ];
            }
        }

        return [
            'class' => (string) $class->namespacedName,
            'types' => array_values(array_unique($types)),
            'marks' => self::marksOf($class),
            'values' => $values,
        ];
    }

    /**
     * The classes a property or promoted parameter is typed to hold: its type, its doc comment and its attributes.
     *
     * @param  Param|Property  $property
     * @param  ParsedFile  $file
     * @return list<string>
     */
    private static function typesOf(Param|Property $property, ParsedFile $file): array
    {
        $types = array_map(
            static fn (Name $name): string => $name->toString(),
            $property->type === null ? [] : NodeIndex::findInstanceOf([$property->type], Name::class),
        );

        $collected = array_filter(
            $property->attrGroups,
            static fn (Node\AttributeGroup $group): bool => ! self::isResolver($group),
        );

        return [
            ...$types,
            ...self::documentedTypesOf($property, $file),
            ...self::classConstantsIn(array_values($collected)),
        ];
    }

    /**
     * The classes the doc comment of the node names.
     *
     * @param  Node  $node
     * @param  ParsedFile  $file
     * @return list<string>
     */
    private static function documentedTypesOf(Node $node, ParsedFile $file): array
    {
        $comment = $node->getDocComment();

        if ($comment === null) {
            return [];
        }

        $types = [];

        foreach ($file->docblockNames() as $use) {
            if ($use->line >= $comment->getStartLine() && $use->line <= $comment->getEndLine()) {
                $types[] = $use->name;
            }
        }

        return $types;
    }

    /**
     * Every class named as `Name::class` within the nodes.
     *
     * @param  list<Node>  $nodes
     * @return list<string>
     */
    private static function classConstantsIn(array $nodes): array
    {
        $names = [];

        foreach (NodeIndex::findInstanceOf($nodes, ClassConstFetch::class) as $fetch) {
            $isClassName = $fetch->name instanceof Identifier && $fetch->name->toString() === 'class';

            if ($isClassName && $fetch->class instanceof Name) {
                $names[] = $fetch->class->toString();
            }
        }

        return $names;
    }

    /**
     * The event groups the class is marked with.
     *
     * @param  ClassLike  $class
     * @return list<string>
     */
    private static function marksOf(ClassLike $class): array
    {
        $marks = [];

        foreach ($class->attrGroups as $group) {
            foreach ($group->attrs as $attribute) {
                if ($attribute->name->toString() === ChangedBy::class) {
                    array_push($marks, ...self::classConstantsIn([$attribute]));
                }
            }
        }

        return $marks;
    }

    /**
     * @param  Node\AttributeGroup  $group
     * @return bool
     */
    private static function isResolver(Node\AttributeGroup $group): bool
    {
        return array_any(
            $group->attrs,
            static fn (Node\Attribute $attribute): bool => $attribute->name->getLast() === 'DataResolver',
        );
    }

    /**
     * @param  Property  $property
     * @return bool
     */
    private static function isPageValue(Property $property): bool
    {
        return array_intersect(self::lastNamesOf($property), self::PAGE_VALUE_TYPES) !== [];
    }

    /**
     * The short names in the property's type.
     *
     * @param  Property  $property
     * @return list<string>
     */
    private static function lastNamesOf(Property $property): array
    {
        if ($property->type === null) {
            return [];
        }

        return array_map(
            static fn (Name $name): string => $name->getLast(),
            NodeIndex::findInstanceOf([$property->type], Name::class),
        );
    }

    /**
     * The groups of every marked class the types lead to, through what each class holds.
     *
     * @param  list<string>  $types
     * @param  array<string, Fact>  $classes
     * @return list<string>
     */
    private static function groupsReachedBy(array $types, array $classes): array
    {
        $groups = [];
        $seen = [];

        while ($types !== []) {
            $type = array_pop($types);

            if (isset($seen[$type]) || ! isset($classes[$type])) {
                continue;
            }

            $seen[$type] = true;

            array_push($groups, ...$classes[$type]['marks']);
            array_push($types, ...$classes[$type]['types']);
        }

        return array_values(array_unique($groups));
    }

    // ----------[ Tests ]----------

    /**
     * What a user can choose from is read again when it changes: a new account shows without a new visit.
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
                $page = 'Tests\Fixtures\ChangingChoices\ChoicePage';
                $group = 'Tests\Fixtures\ChangingChoices\ChoiceEvent';

                return [
                    new FixtureCase('a choice read once or without its event group is listed however deep it lies', [
                        'tests/Fixtures/ChangingChoices',
                    ], [
                        "{$page}::\$deep holds choices that {$group} changes",
                        "{$page}::\$once holds choices that {$group} changes",
                        "{$page}::\$other holds choices that {$group} changes",
                    ]),
                ];
            }

            #[TimeLimit(seconds: 15, reason: 'It parses every PHP file of app and the domains.')]
            public function test_every_value_with_choices_is_read_again_when_they_change(): void
            {
                $this->assertNoResults(
                    CodeValidatorRegistry::findingsOf(ChangingChoiceValidator::class),
                    CodeValidatorRegistry::messageOf(ChangingChoiceValidator::class),
                );
            }
        };
    }
}
