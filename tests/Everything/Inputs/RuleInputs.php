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
    /**
     * From how many characters a field takes a text and no id.
     */
    private const int TEXT_FROM = 100;

    private const int TOO_LONG = 100_000;

    /**
     * How many values of one list get an input of their own.
     */
    private const int MOST_CASES = 40;

    public function __construct(private RuleValueMaker $maker) {}

    /**
     * The inputs, with the values given in each of them, in the place of those of the rules.
     *
     * @param  array<string, mixed>  $rules
     * @param  array<string, mixed>  $given
     * @param  array<string, mixed>  $known  the likeliest value of a field, for the inputs that hold it
     * @return list<CallInput>
     */
    public function of(array $rules, array $given = [], array $known = []): array
    {
        // What is given for a group stands for the whole of it, so no rule for a part of the group adds to it.
        $rules = array_filter(
            $rules,
            static fn (string $field): bool => ! isset($given[Str::before($field, '.')]) || ! str_contains($field, '.'),
            ARRAY_FILTER_USE_KEY,
        );

        $byField = array_map(self::listOf(...), $rules);
        $values = array_map($this->maker->valuesFor(...), array_keys($byField), $byField);

        $values = array_filter(
            array_combine(array_keys($byField), $values),
            static fn (array $fitting): bool => $fitting !== [],
        );

        $first = array_map(static fn (array $fitting): mixed => $fitting[0], $values);
        $first = [...$first, ...array_intersect_key($known, $byField)];

        $required = array_filter(
            $first,
            static fn (string $field): bool => self::isNeeded($field, $byField),
            ARRAY_FILTER_USE_KEY,
        );

        $smallestValues = [...self::nested($required), ...$given];
        $filledValues = [...self::nested($first), ...$given];
        $inputs = [new CallInput('smallest', $smallestValues)];

        if ($filledValues !== $smallestValues) {
            $inputs[] = new CallInput('everything filled in', $filledValues);
        }

        foreach ($values as $field => $fitting) {
            if (self::isChoice($byField[$field])) {
                $others = Arr::except($given, Str::before($field, '.'));

                foreach (array_slice($fitting, 1, self::MOST_CASES) as $case) {
                    $inputs[] = new CallInput(
                        "{$field} = ".json_encode($case),
                        [
                            ...self::nested([
                                ...$first,
                                $field => $case,
                            ]),
                            ...$others,
                        ],
                    );
                }
            }
        }

        return [...$inputs, ...$this->wrongOnes($smallestValues, $filledValues, $required, $byField)];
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

            // What misses in one item of a list may be answered for that item alone.
            $isInList = $place !== $field;

            // What has to be there and may be empty can also count as empty when it is left out.
            $mayBeEmpty = in_array('present', $rules[$field], true) && ! in_array('required', $rules[$field], true);

            // What another value asks for may be left out beside this one.
            $isAsked = array_any($rules[$field], static fn (mixed $rule): bool => $rule instanceof RequiredIf);
            $mustBeRefused = ! $isInList && ! $mayBeEmpty && ! $isAsked && ! self::excluded($rules[$field], $smallest);

            $wrong[] = new CallInput("without {$field}", Arr::except($smallest, $place), false, $mustBeRefused);
        }

        $ids = array_filter($smallest, $this->isId(...), ARRAY_FILTER_USE_BOTH);

        foreach (array_filter($ids, static fn (string $field): bool => ! self::holdsText($rules[$field] ?? []), ARRAY_FILTER_USE_KEY) as $field => $id) {
            $type = $field === 'id' && is_string($smallest['type'] ?? null) ? $smallest['type'] : $field;
            $another = $this->maker->idOfAnotherType($id, $type);
            $mustBeRefused = ! self::excluded($rules[$field] ?? [], $smallest);

            $wrong[] = new CallInput("{$field} an id of another type", [
                ...$smallest,
                $field => $another,
            ], false, $mustBeRefused);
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
                ! self::excluded($ofField, $filled),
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
     * Whether the form excludes this field for the other values in the call.
     *
     * @param  list<mixed>  $rules
     * @param  array<string, mixed>  $values
     */
    private static function excluded(array $rules, array $values): bool
    {
        foreach ($rules as $rule) {
            if (! is_string($rule) || ! Str::startsWith($rule, ['exclude_if:', 'exclude_unless:'])) {
                continue;
            }

            $parts = explode(',', Str::after($rule, ':'));
            $field = array_shift($parts);
            $matches = in_array($values[$field] ?? null, $parts, true);

            if ($matches === str_starts_with($rule, 'exclude_if:')) {
                return true;
            }
        }

        return false;
    }

    /**
     * Whether the rules let in a text far longer than an id, so the field holds words that may name a record by chance.
     *
     * @param  list<mixed>  $rules
     * @return bool
     */
    private static function holdsText(array $rules): bool
    {
        return array_any(
            $rules,
            static fn (mixed $rule): bool => is_string($rule) && str_starts_with($rule, 'max:')
                && (int) substr($rule, 4) >= self::TEXT_FROM,
        );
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
     * Whether the field has to be there: a part of a group only when the group itself has to be.
     *
     * @param  string  $field
     * @param  array<string, list<mixed>>  $rules
     * @return bool
     */
    private static function isNeeded(string $field, array $rules): bool
    {
        $group = Str::contains($field, '.') ? Str::beforeLast($field, '.') : '';

        if (str_ends_with($field, '.*') && isset($rules[$group])) {
            return self::isNeeded($group, $rules);
        }

        return self::isRequired($rules[$field])
            && ($group === '' || ! isset($rules[$group]) || self::isNeeded($group, $rules));
    }

    /**
     * @param  list<mixed>  $rules
     * @return bool
     */
    private static function isRequired(array $rules): bool
    {
        return ! in_array('sometimes', $rules, true) && array_any(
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
