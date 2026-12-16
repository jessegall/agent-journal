<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Data;

use Override;
use PhpParser\Node;
use PhpParser\Node\Attribute;
use PhpParser\Node\AttributeGroup;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\Property;
use Spatie\LaravelData\Contracts\BaseData;
use Spatie\LaravelData\Support\Validation\ValidationRule;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Tools\Data\ValidationAttributeListWriter;

/**
 * On a property of a value class the validation attributes stand together in one list and nothing else stands in it;
 * an attribute that is no validation rule, such as a cast, has a list of its own.
 *
 * @extends CodeValidator<string>
 */
final readonly class ValidationAttributeListValidator extends CodeValidator
{
    /**
     * The fault.
     */
    private const string FAULT = 'the validation attributes do not stand together in one list';

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'validation-attribute-list:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $faults = [];

        foreach (self::regroupingsIn($file->statements) as $regrouping) {
            $line = $regrouping['holder']->getStartLine();

            $faults[] = "{$line}\t".self::FAULT;
        }

        return $faults;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Put the validation attributes in one list and every other attribute outside it. '
            .'Fix them all with php tools/refactor validation-attribute-lists --apply';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fixingTool(): RefactorTool
    {
        return new ValidationAttributeListWriter();
    }

    /**
     * Each property or promoted parameter of a value class whose attribute lists are not as they should be, with the
     * lists it should have.
     *
     * @param  array<Node>  $statements
     * @return list<array{holder: Property|Param, groups: list<AttributeGroup>}>
     */
    public static function regroupingsIn(array $statements): array
    {
        $regroupings = [];

        foreach (NodeIndex::findInstanceOf($statements, Class_::class) as $class) {
            foreach (self::isValueClass($class) ? self::holdersOf($class) : [] as $holder) {
                $groups = self::groupsFor($holder);

                if (self::shapeOf($holder->attrGroups) !== self::shapeOf($groups)) {
                    $regroupings[] = [
                        'holder' => $holder,
                        'groups' => $groups,
                    ];
                }
            }
        }

        return $regroupings;
    }

    /**
     * Whether the class extends, directly or through a base, a Data, Dto or Resource.
     */
    private static function isValueClass(Class_ $class): bool
    {
        if ($class->extends === null) {
            return false;
        }

        $parent = CodebaseTree::resolvedNameOf($class->extends);

        return ParsedFile::isExistingClass($parent) && ParsedFile::matchesType($parent, BaseData::class);
    }

    /**
     * The properties and the promoted parameters of the class that carry attributes.
     *
     * @param  Class_  $class
     * @return list<Property|Param>
     */
    private static function holdersOf(Class_ $class): array
    {
        $holders = [];

        foreach ([
            ...NodeIndex::findInstanceOf([$class], Property::class),
            ...self::promotedParametersOf($class),
        ] as $holder) {
            if ($holder->attrGroups !== []) {
                $holders[] = $holder;
            }
        }

        return $holders;
    }

    /**
     * The constructor's parameters that are properties too.
     *
     * @param  Class_  $class
     * @return list<Param>
     */
    private static function promotedParametersOf(Class_ $class): array
    {
        $parameters = NodeIndex::findInstanceOf([$class], Param::class);

        return array_values(array_filter($parameters, static fn (Param $parameter): bool => $parameter->flags !== 0));
    }

    /**
     * The lists the holder should have: all the validation attributes in one list where the first of them stands, and every
     * other attribute out of it, in the list it stood in.
     *
     * @param  Property|Param  $holder
     * @return list<AttributeGroup>
     */
    private static function groupsFor(Property|Param $holder): array
    {
        $validationGroup = self::validationGroupOf($holder);
        $groups = [];
        $isValidationGroupAdded = false;

        foreach ($holder->attrGroups as $group) {
            $others = array_values(array_filter($group->attrs, self::isPlainAttribute(...)));

            if ($others !== []) {
                $groups[] = count($others) === count($group->attrs) ? $group : new AttributeGroup($others);
            }

            $isFirstWithValidation = ! $isValidationGroupAdded && count($others) < count($group->attrs);

            if ($isFirstWithValidation) {
                $groups[] = $validationGroup;

                $isValidationGroupAdded = true;
            }
        }

        return $groups;
    }

    /**
     * One list of every validation attribute of the holder in their order, with the comments of the lists they stood in.
     */
    private static function validationGroupOf(Property|Param $holder): AttributeGroup
    {
        $validations = [];
        $comments = [];

        foreach ($holder->attrGroups as $group) {
            $groupValidations = array_values(array_filter($group->attrs, self::isValidation(...)));

            if ($groupValidations !== []) {
                $validations = [
                    ...$validations,
                    ...$groupValidations,
                ];

                $comments = [
                    ...$comments,
                    ...$group->getComments(),
                ];
            }
        }

        $validationGroup = new AttributeGroup($validations);

        $validationGroup->setAttribute('comments', $comments);

        return $validationGroup;
    }

    /**
     * Whether the attribute is a validation attribute, told by its class.
     */
    private static function isValidation(Attribute $attribute): bool
    {
        $name = CodebaseTree::resolvedNameOf($attribute->name);

        return ParsedFile::isLoadable($name) && ParsedFile::matchesType($name, ValidationRule::class);
    }

    /**
     * Whether the attribute is no validation attribute.
     */
    private static function isPlainAttribute(Attribute $attribute): bool
    {
        return ! self::isValidation($attribute);
    }

    /**
     * Which attributes stand in which list, by the identity of each attribute.
     *
     * @param  array<AttributeGroup>  $groups
     * @return list<list<int>>
     */
    private static function shapeOf(array $groups): array
    {
        $shape = [];

        foreach ($groups as $group) {
            $shape[] = array_values(array_map(spl_object_id(...), $group->attrs));
        }

        return $shape;
    }

    // ----------[ Tests ]----------

    /**
     * Mixed and split lists of a value class are found; a right one, a list without checks and another class are not.
     */
    #[Override]
    public function tests(): CodeValidatorTestCase
    {
        return new class($this) extends CodeValidatorTestCase
        {
            /**
             * The fixture.
             */
            private const string FIXTURE = 'tests/Fixtures/ValidationAttributeLists/ProfileData.php';

            /**
             * @return list<FixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                $fault = 'the validation attributes do not stand together in one list';

                return [
                    new FixtureCase(
                        'a mixed and a split list are found; a right one, a list without checks and a plain class are not',
                        [
                            self::FIXTURE,
                            'tests/Fixtures/ValidationAttributeLists/PlainNote.php',
                        ],
                        [
                            "15\t{$fault}",
                            "18\t{$fault}",
                            "30\t{$fault}",
                        ],
                        leftAfterTool: [],
                    ),
                ];
            }
        };
    }
}
