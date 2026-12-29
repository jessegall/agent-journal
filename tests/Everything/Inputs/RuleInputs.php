<?php

declare(strict_types=1);

namespace Tests\Everything\Inputs;

use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\RequiredIf;

/**
 * Makes the inputs of a set of rules: the smallest, one with everything, one for each value of a list, and wrong ones.
 */
final readonly class RuleInputs
{
    /**
     * A text no field of the journal takes.
     */
    private const int TOO_LONG = 100_000;

    /**
     * How many values of one list get an input of their own.
     */
    private const int MOST_CASES = 40;

    public function __construct(private RuleValueMaker $maker) {}

    /**
     * The inputs, with the values given beside those of the rules in each of them.
     *
     * @param  array<string, mixed>  $rules
     * @param  array<string, mixed>  $given
     * @return list<CallInput>
     */
    public function of(array $rules, array $given = []): array
    {
        $byField = array_map(self::listOf(...), $rules);
        $values = array_map($this->maker->valuesFor(...), array_keys($byField), $byField);
        $values = array_filter(
            array_combine(array_keys($byField), $values),
            static fn (array $fitting): bool => $fitting !== [],
        );

        $first = array_map(static fn (array $fitting): mixed => $fitting[0], $values);
        $required = array_filter(
            $first,
            static fn (string $field): bool => self::isRequired($byField[$field]),
            ARRAY_FILTER_USE_KEY,
        );

        $smallest = [...$given, ...self::nested($required)];
        $filled = [...$given, ...self::nested($first)];
        $inputs = [new CallInput('smallest', $smallest)];

        if ($filled !== $smallest) {
            $inputs[] = new CallInput('everything filled in', $filled);
        }

        foreach ($values as $field => $fitting) {
            if (self::isChoice($byField[$field])) {
                foreach (array_slice($fitting, 1, self::MOST_CASES) as $case) {
                    $inputs[] = new CallInput(
                        "{$field} = ".json_encode($case),
                        [...$given, ...self::nested([...$first, $field => $case])],
                    );
                }
            }
        }

        return [...$inputs, ...$this->wrongOnes($smallest, $filled, $required, $byField)];
    }

    /**
     * What breaks the rules, one field at a time.
     *
     * @param  array<string, mixed>  $smallest
     * @param  array<string, mixed>  $filled
     * @param  array<string, mixed>  $required
     * @param  array<string, list<mixed>>  $rules
     * @return list<CallInput>
     */
    private function wrongOnes(array $smallest, array $filled, array $required, array $rules): array
    {
        $wrong = [];

        foreach (array_keys($required) as $field) {
            $place = str_replace('*', '0', $field);
            $wrong[] = new CallInput("without {$field}", Arr::except($smallest, $place), false, true);
        }

        foreach (array_filter($smallest, $this->isId(...), ARRAY_FILTER_USE_BOTH) as $field => $id) {
            $another = $this->maker->idOfAnotherType($id);
            $wrong[] = new CallInput("{$field} an id of another type", [...$smallest, $field => $another], false, true);
        }

        foreach ($rules as $field => $ofField) {
            if (str_contains($field, '*')) {
                continue;
            }

            $isList = in_array('array', $ofField, true);
            $wrong[] = new CallInput(
                "{$field} of a wrong type",
                self::with($filled, $field, $isList ? 'words' : ['a' => ['b']]),
                false,
                true,
            );

            if (! $isList) {
                $wrong[] = new CallInput(
                    "{$field} far too long",
                    self::with($filled, $field, str_repeat('x', self::TOO_LONG)),
                    false,
                );
                $wrong[] = new CallInput(
                    "{$field} an id that is not there",
                    self::with($filled, $field, Str::lower((string) Str::ulid())),
                    false,
                );
            }
        }

        return $wrong;
    }

    /**
     * Whether the value is the id of a record the field is named after, and no text that holds one by chance.
     */
    private function isId(mixed $value, string $field): bool
    {
        return is_string($value) && Str::isUlid($value) && $this->maker->namesRecord($field);
    }

    /**
     * @param  array<string, mixed>  $values
     * @param  string  $field
     * @param  mixed  $value
     * @return array<string, mixed>
     */
    private static function with(array $values, string $field, mixed $value): array
    {
        Arr::set($values, $field, $value);

        return $values;
    }

    /**
     * The values by their nested names, one item for each list.
     *
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    private static function nested(array $values): array
    {
        $nested = [];

        ksort($values);

        foreach ($values as $field => $value) {
            Arr::set($nested, str_replace('*', '0', (string) $field), $value);
        }

        return $nested;
    }

    /**
     * @param  mixed  $rules
     * @return list<mixed>
     */
    private static function listOf(mixed $rules): array
    {
        if (is_string($rules)) {
            return explode('|', $rules);
        }

        return array_values(Arr::wrap($rules));
    }

    /**
     * @param  list<mixed>  $rules
     * @return bool
     */
    private static function isRequired(array $rules): bool
    {
        return array_any(
            $rules,
            static fn (mixed $rule): bool => $rule === 'required' || $rule === 'present' || $rule instanceof RequiredIf,
        );
    }

    /**
     * Whether the field takes one of a few values.
     *
     * @param  list<mixed>  $rules
     * @return bool
     */
    private static function isChoice(array $rules): bool
    {
        return array_any($rules, static fn (mixed $rule): bool => $rule === 'boolean'
            || (is_object($rule) || is_string($rule)) && Str::startsWith(
                is_string($rule) ? $rule : $rule::class,
                [
                    'in:',
                    'Illuminate\Validation\Rules\In',
                    'Illuminate\Validation\Rules\Enum',
                    'App\Engine\Data\Validation\ShortEnumRule',
                ],
            ));
    }
}
