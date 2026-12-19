<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Models;

use Override;
use PhpParser\Node\Attribute;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Param;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassConst;
use PhpParser\Node\Stmt\Property;
use Spatie\LaravelData\Attributes\PropertyForMorph;
use Spatie\LaravelData\Contracts\PropertyMorphableData;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Finds each morphed Data class whose MORPHED_BY constant names no #[PropertyForMorph] property of the class, so the
 * key morph() reads its properties by cannot go stale when the property is renamed.
 *
 * @extends CodeValidator<string>
 */
final readonly class MorphKeyScan extends CodeValidator
{
    /**
     * The constant that names the property a class is morphed by.
     */
    public const string KEY_CONSTANT = 'MORPHED_BY';

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'morph-keys-1';
    }

    /**
     * @param  ParsedFile  $file
     * @return list<string>
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $results = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            if (! self::isMorphable($class)) {
                continue;
            }

            $key = self::keyOf($class);
            $morphedBy = self::morphProperties($class);

            if ($key !== null && ! in_array($key, $morphedBy, true)) {
                $name = $class->namespacedName?->toString() ?? $file->path;

                $results[] = "{$name}::".self::KEY_CONSTANT." names {$key}, which is no #[PropertyForMorph] property";
            }
        }

        return $results;
    }

    /**
     * @param  Class_  $class
     * @return bool
     */
    private static function isMorphable(Class_ $class): bool
    {
        foreach ($class->implements as $interface) {
            if ($interface->toString() === PropertyMorphableData::class) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  Class_  $class
     * @return string|null
     */
    private static function keyOf(Class_ $class): string|null
    {
        foreach ($class->getConstants() as $constants) {
            foreach (self::constantsNamedKey($constants) as $value) {
                return $value;
            }
        }

        return null;
    }

    /**
     * @param  ClassConst  $constants
     * @return list<string>
     */
    private static function constantsNamedKey(ClassConst $constants): array
    {
        $values = [];

        foreach ($constants->consts as $constant) {
            if ($constant->name->toString() === self::KEY_CONSTANT && $constant->value instanceof String_) {
                $values[] = $constant->value->value;
            }
        }

        return $values;
    }

    /**
     * The names of the class's properties marked #[PropertyForMorph], declared or promoted.
     *
     * @param  Class_  $class
     * @return list<string>
     */
    private static function morphProperties(Class_ $class): array
    {
        $names = [];

        foreach ($class->getProperties() as $property) {
            if (self::isMarked($property)) {
                array_push($names, ...array_map(fn ($item) => $item->name->toString(), $property->props));
            }
        }

        foreach ($class->getMethod('__construct')->params ?? [] as $parameter) {
            if (self::isMarked($parameter) && $parameter->var instanceof Variable && is_string($parameter->var->name)) {
                $names[] = $parameter->var->name;
            }
        }

        return $names;
    }

    /**
     * @param  Property|Param  $node
     * @return bool
     */
    private static function isMarked(Property|Param $node): bool
    {
        foreach ($node->attrGroups as $group) {
            $marks = array_filter(
                $group->attrs,
                fn (Attribute $attribute) => $attribute->name->toString() === PropertyForMorph::class,
            );

            if ($marks !== []) {
                return true;
            }
        }

        return false;
    }

    // ----------[ Tests ]----------

    /**
     * Its own tests, for what its fixtures cannot say: none written yet.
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
                    new FixtureCase('every morph key constant names a morph property', ['tests/Fixtures/Architecture/MorphKeys'], [
                        'Tests\Fixtures\Architecture\MorphKeys\StaleMorphKey::MORPHED_BY names state, which is no #[PropertyForMorph] property',
                    ]),
                    new FixtureCase('a constant that names no morph property is found', ['tests/Fixtures/Architecture/MorphKeys'], [
                        'Tests\Fixtures\Architecture\MorphKeys\StaleMorphKey::MORPHED_BY names state, which is no #[PropertyForMorph] property',
                    ]),
                    new FixtureCase('a constant that names a promoted morph property passes', ['tests/Fixtures/Architecture/MorphKeys'], [
                        'Tests\Fixtures\Architecture\MorphKeys\StaleMorphKey::MORPHED_BY names state, which is no #[PropertyForMorph] property',
                    ]),
                ];
            }
        };
    }
}
