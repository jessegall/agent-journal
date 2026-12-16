<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Models;

use Override;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\ParsedFile;

/**
 * A model column cast to a plain array whose type, stated in casts()'s doc comment as "@column <name> <type>", holds
 * more than scalars or is not stated: an array shape, a nested list or a mixed value. Such a column is cast to a Data
 * class, or DataCollection::class.':'.ItemData::class for a list of them. Each fault is "line<TAB>column <name> ...".
 *
 * @extends CodeValidator<string>
 */
final readonly class ArrayCastValidator extends CodeValidator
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

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'array-casts:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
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

    /**
     * {@inheritDoc}
     */
    #[Override]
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

    // ----------[ Tests ]----------

    /**
     * A model column whose items are not plain scalars is cast to Laravel Data, the Data class or a collection of one,
     * never to an array of shapes. tools/refactoring/array-casts.php lists every other.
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
                    new FixtureCase('no model casts structured values to an array', ['tests/Fixtures/ArrayCasts/ShapedArrayCast.php'], [
                        '30	column entries is cast to an array of list<array{name:string,size:int}>: cast it to a Data class or a collection of one',
                        '31	column notes is cast to an array of no stated type: cast it to a Data class or a collection of one',
                    ]),
                    new FixtureCase('an array of shapes is listed and scalar arrays are not', ['tests/Fixtures/ArrayCasts/ShapedArrayCast.php'], [
                        '30	column entries is cast to an array of list<array{name:string,size:int}>: cast it to a Data class or a collection of one',
                        '31	column notes is cast to an array of no stated type: cast it to a Data class or a collection of one',
                    ]),
                ];
            }

            /**
             * The untyped notes.
             */
            private const string UNTYPED_NOTES = 'column notes is cast to an array of no stated type';

            /**
             * The tags.
             */
            private const string TAGS = 'column tags';

            /**
             * The counts.
             */
            private const string COUNTS = 'column counts';

            /**
             * The how to fix.
             */
            private const string HOW_TO_FIX = 'Cast each to a Data class or DataCollection::class.\':\'.ItemData::class: ';

            /**
             * The fixture.
             */
            private const string FIXTURE = 'tests/Fixtures/ArrayCasts/ShapedArrayCast.php';

            public function test_no_model_casts_structured_values_to_an_array(): void
            {
                $output = $this->validateOutput(...self::modelPaths());

                $this->assertNoResults(trim($output), self::HOW_TO_FIX.$output);
            }

            public function test_an_array_of_shapes_is_listed_and_scalar_arrays_are_not(): void
            {
                $output = $this->validateOutput(self::FIXTURE);

                $entries = 'column entries is cast to an array of list<array{name:string,size:int}>';

                $this->assertStringContainsString($entries, $output);
                $this->assertStringContainsString(self::UNTYPED_NOTES, $output);
                $this->assertStringNotContainsString(self::TAGS, $output);
                $this->assertStringNotContainsString(self::COUNTS, $output);
            }

            /**
             * @param  string  ...$paths
             * @return string
             */
            private function validateOutput(string ...$paths): string
            {
                return self::validatorFaults(ArrayCastValidator::class, ...$paths);
            }
        };
    }
}
