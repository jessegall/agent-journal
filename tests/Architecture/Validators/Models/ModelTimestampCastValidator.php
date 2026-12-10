<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Models;

use Illuminate\Database\Eloquent\Model;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\Class_;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Deprecated\Support\ScanCache\NodeIndex;
use Tests\Deprecated\Support\ScanCache\ParsedFile;

/**
 * A model that casts created_at or updated_at in casts() or $casts, which Eloquent already reads as the project's
 * immutable dates. Each fault is "line<TAB>Class casts column".
 *
 * @extends ArchitectureValidator<string>
 */
final readonly class ModelTimestampCastValidator extends ArchitectureValidator
{
    private const array TIMESTAMP_COLUMNS = ['created_at', 'updated_at'];

    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'model-timestamp-casts:1';
    }

    public function collect(ParsedFile $file): array
    {
        if (! str_contains($file->path, '/Models/')) {
            return [];
        }

        $faults = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            $name = $class->namespacedName?->toString() ?? '';

            if ($name === '' || ! ParsedFile::extendsType($name, Model::class)) {
                continue;
            }

            foreach (self::castArraysOf($class) as $cast) {
                foreach ($cast->items as $item) {
                    $key = $item->key;

                    if ($key instanceof String_ && in_array($key->value, self::TIMESTAMP_COLUMNS, true)) {
                        $faults[] = "{$item->getStartLine()}\t{$name} casts {$key->value}";
                    }
                }
            }
        }

        return $faults;
    }

    public function message(): string
    {
        return 'Remove these timestamp casts.';
    }

    /**
     * The arrays a model writes its casts in: what casts() returns and the default of $casts.
     *
     * @return list<Array_>
     */
    private static function castArraysOf(Class_ $class): array
    {
        $arrays = [];

        foreach ($class->getMethods() as $method) {
            if ($method->name->toString() === 'casts') {
                $arrays = [...$arrays, ...NodeIndex::findInstanceOf($method, Array_::class)];
            }
        }

        foreach ($class->getProperties() as $property) {
            $declared = $property->props[0];

            if ($declared->name->toString() === 'casts' && $declared->default instanceof Array_) {
                $arrays[] = $declared->default;
            }
        }

        return $arrays;
    }

    // ----------[ Tests ]----------

    /**
     * Its own tests, for what its fixtures cannot say: none written yet.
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
                        'created_at in casts() and updated_at in $casts are found',
                        ['tests/Deprecated/Fixtures/ModelTimestampCastValidator/Bad'],
                        [
                            "14\tTests\\Fixtures\\ModelTimestampCastValidator\\Bad\\Models\\Moon casts created_at",
                            "19\tTests\\Fixtures\\ModelTimestampCastValidator\\Bad\\Models\\Moon casts updated_at",
                        ],
                    ),
                    new FixtureCase('a model casting only other columns is kept', ['tests/Deprecated/Fixtures/ModelTimestampCastValidator/Good'], []),
                ];
            }
        };
    }
}
