<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators;

use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Architecture\Engine\FixtureCase;

/**
 * A model column cast to a plain array whose type, stated in casts()'s doc comment as "@column <name> <type>", holds
 * more than scalars or is not stated: an array shape, a nested list or a mixed value. Such a column is cast to a Data
 * class, or DataCollection::class.':'.ItemData::class for a list of them, so the model hands back typed objects; a list
 * or map of scalars keeps its array cast. Each fault is "line<TAB>column <name> ...".
 *
 * @extends ArchitectureValidator<string>
 */
final readonly class ArrayCastValidator extends ArchitectureValidator
{
    /**
     * The array casts Laravel writes as a plain string.
     */
    private const string ARRAY_CASTS = '/\'(\w+)\' => \'(array|json|object|collection|encrypted:array|encrypted:collection)\'/';

    /**
     * A documented type that holds only scalars: a list or a map of strings, ints, floats or bools, maybe null.
     */
    private const string SCALAR_ARRAY = '/^(?:list|array|non-empty-list|non-empty-array)<(?:(?:string|int|array-key), ?)?'
        .'(?:string|int|float|bool|non-empty-string|positive-int|non-negative-int)>(?:\|null)?$/';

    public function key(): string
    {
        return 'array-casts:1';
    }

    public function collect(ParsedFile $file): array
    {
        $source = $file->code;

        if (! str_contains($source, 'function casts(')) {
            return [];
        }

        self::regexMatchAll(self::ARRAY_CASTS, $source, $casts, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);
        $faults = [];

        foreach ($casts as [$line, $column]) {
            $documented = self::columnType($source, $column[0]);

            if (self::regexMatch(self::SCALAR_ARRAY, $documented) === 1) {
                continue;
            }

            $number = substr_count(substr($source, 0, $line[1]), "\n") + 1;
            $faults[] = "{$number}\tcolumn {$column[0]} is cast to an array of {$documented}: cast it to a Data class or "
                .'a collection of one';
        }

        return $faults;
    }

    public function message(): string
    {
        return 'Cast each structured array column to a Data class or a collection of one.';
    }

    /**
     * The type the casts() doc comment states for a column, as "@column <name> <type>".
     */
    private static function columnType(string $source, string $column): string
    {
        if (self::regexMatch('/@column '.$column.' (\S+)/', $source, $type) !== 1) {
            return 'no stated type';
        }

        return $type[1];
    }
    /**
     * @return list<FixtureCase>
     */
    public function fixtureCases(): array
    {
        return [new FixtureCase('no model casts structured values to an array', ['tests/Fixtures/ArrayCasts/ShapedArrayCast.php'], ['30	column entries is cast to an array of list<array{name:string,size:int}>: cast it to a Data class or a collection of one', '31	column notes is cast to an array of no stated type: cast it to a Data class or a collection of one']), new FixtureCase('an array of shapes is listed and scalar arrays are not', ['tests/Fixtures/ArrayCasts/ShapedArrayCast.php'], ['30	column entries is cast to an array of list<array{name:string,size:int}>: cast it to a Data class or a collection of one', '31	column notes is cast to an array of no stated type: cast it to a Data class or a collection of one'])];
    }
}
