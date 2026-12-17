<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Data;

use App\Casts\OptionCast;
use Override;
use PhpParser\Node;
use PhpParser\Node\Attribute;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Name;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt\Property;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Tools\Data\OptionCastAttributeRemover;

/**
 * An Option property of a value class that names OptionCast in #[WithCast], #[WithTransformer] or
 * #[WithCastAndTransformer] without the class it holds: laravel-data casts and sends out every Option through
 * OptionCast already. Each fault is "line<TAB>Attribute names OptionCast".
 *
 * @extends CodeValidator<string>
 */
final readonly class OptionCastAttributeValidator extends CodeValidator
{
    /**
     * The attributes of laravel-data that name a cast or a transformer.
     */
    private const array CAST_ATTRIBUTES = [
        'WithCast',
        'WithTransformer',
        'WithCastAndTransformer',
    ];

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'option-cast-attribute:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $faults = [];

        foreach (self::attributesIn($file->statements) as $attribute) {
            $faults[] = "{$attribute->getStartLine()}\t{$attribute->name->getLast()} names OptionCast";
        }

        return $faults;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'laravel-data casts and sends out every Option property through OptionCast already: drop the attribute '
            .'that names it without a class. Fix them all with php tools/refactor option-cast-attributes --apply';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fixingTool(): RefactorTool
    {
        return new OptionCastAttributeRemover();
    }

    /**
     * The attributes on properties and promoted parameters that name OptionCast alone.
     *
     * @param  array<Node>  $statements
     * @return list<Attribute>
     */
    public static function attributesIn(array $statements): array
    {
        $found = [];

        $properties = [
            ...NodeIndex::findInstanceOf($statements, Property::class),
            ...NodeIndex::findInstanceOf($statements, Param::class),
        ];

        foreach ($properties as $property) {
            foreach ($property->attrGroups as $group) {
                foreach ($group->attrs as $attribute) {
                    if (self::namesOptionCastAlone($attribute)) {
                        $found[] = $attribute;
                    }
                }
            }
        }

        return $found;
    }

    /**
     * Whether the attribute is a cast attribute of laravel-data given OptionCast and nothing else.
     */
    private static function namesOptionCastAlone(Attribute $attribute): bool
    {
        $value = count($attribute->args) === 1 ? $attribute->args[0]->value : null;

        $isOptionCast = $value instanceof ClassConstFetch && $value->class instanceof Name
            && $value->class->getLast() === class_basename(OptionCast::class);

        return $isOptionCast && in_array($attribute->name->getLast(), self::CAST_ATTRIBUTES, true);
    }

    // ----------[ Tests ]----------

    /**
     * An attribute naming OptionCast alone is found; one naming the class it holds is not.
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
                        'an attribute that names OptionCast alone is found; one that names the class it holds is not',
                        [
                            'tests/Fixtures/OptionCastAttributes',
                        ],
                        [
                            "18\tWithCastAndTransformer names OptionCast",
                            "21\tWithCast names OptionCast",
                        ],
                    ),
                ];
            }
        };
    }
}
