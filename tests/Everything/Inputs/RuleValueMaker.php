<?php

declare(strict_types=1);

namespace Tests\Everything\Inputs;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Enum;
use Illuminate\Validation\Rules\File;
use Illuminate\Validation\Rules\In;
use ReflectionProperty;
use Throwable;

/**
 * Makes a value the rules of a field allow: it tries values that are likely for the name of the field and its rules,
 * and has the validator of the journal itself choose.
 */
final readonly class RuleValueMaker
{
    /**
     * The password of every user a test makes.
     */
    private const string PASSWORD = 'secret-words';

    /**
     * The texts that fit most rules on how a text looks, tried in this order.
     */
    private const array TEXTS = [
        'Made up words',
        'made-up',
        'word',
        'https://example.com/made/up',
        'someone@example.com',
        '203.0.113.7',
        '1.0.0',
        '/projects/made-up',
        '2027-01-02',
        '2027-01-02T10:00',
        '2027-01-02T10:00:00+00:00',
        '10:00',
        'Europe/Amsterdam',
        '#336699',
        '123456',
        '0123456789ab',
        '0123456789abcdef0123456789abcdef01234567',
        '0123456789abcdef0123456789abcdef0123456789abcdef0123456789abcdef',
        'octo-test/hello',
        '',
    ];

    public function __construct(private RecordFinder $records) {}

    /**
     * The values the rules allow for the field, the likeliest first; none when nothing that is tried fits.
     *
     * @param  string  $field
     * @param  list<mixed>  $rules
     * @return list<mixed>
     */
    public function valuesFor(string $field, array $rules): array
    {
        $fitting = array_filter(
            $this->candidatesFor($field, $rules),
            static fn (mixed $value): bool => self::fits($value, $rules),
        );

        return array_values($fitting);
    }

    /**
     * Whether the field is named after a type of record.
     */
    public function namesRecord(string $field): bool
    {
        return $this->records->idFor($field)->isDefined();
    }

    /**
     * The id of a record of another type than that of the id.
     */
    public function idOfAnotherType(string $id, string $recordType = ''): string
    {
        foreach (array_diff(['document', 'note'], [$recordType]) as $type) {
            $others = $this->records->idFor($type)->filter(static fn (string $other): bool => $other !== $id);

            foreach ($others as $other) {
                return $other;
            }
        }

        return Str::lower((string) Str::ulid());
    }

    /**
     * What is tried for the field: every case of an enum or a list, else records for its name, then the plain values.
     *
     * @param  string  $field
     * @param  list<mixed>  $rules
     * @return list<mixed>
     */
    private function candidatesFor(string $field, array $rules): array
    {
        foreach ($rules as $rule) {
            if ($rule instanceof Enum) {
                $enum = new ReflectionProperty(Enum::class, 'type')->getValue($rule);

                return array_column($enum::cases(), 'value');
            }

            if ($rule instanceof In || (is_string($rule) && str_starts_with($rule, 'in:'))) {
                return str_getcsv(Str::after((string) $rule, 'in:'), escape: '');
            }
        }

        // An item of a list stands for what the list is named after.
        $name = Str::afterLast(Str::chopEnd($field, '.*'), '.');
        $words = array_filter($rules, is_string(...));

        return match (true) {
            in_array('boolean', $words, true) => [true, false],
            in_array('file', $words, true) || array_any($rules, self::takesFile(...)) => [
                UploadedFile::fake()->createWithContent('made-up.md', '# Made up words'),
                UploadedFile::fake()->createWithContent('made-up.txt', 'Made up words'),
            ],
            in_array('integer', $words, true), in_array('numeric', $words, true) => $this->records->startingAtTurn(
                [...self::boundsIn($words), 1, 2, 3, 5, 60, 5000],
            ),
            in_array('array', $words, true) => $this->listsFor($name),
            Str::contains($name, 'password', ignoreCase: true) => [self::PASSWORD],
            default => [
                ...$this->records->referencesFor($name),
                ...$this->records->idFor($name),
                ...$this->records->storedValuesFor($name),
                ...self::TEXTS,
            ],
        };
    }

    /**
     * Whether the rule is that of a file.
     */
    private static function takesFile(mixed $rule): bool
    {
        return $rule instanceof File;
    }

    /**
     * The lists that are tried: an empty one, one with a record for the name, and one with a text.
     *
     * @param  string  $name
     * @return list<list<string>>
     */
    private function listsFor(string $name): array
    {
        $records = [
            ...$this->records->referencesFor($name),
            ...$this->records->idFor($name),
            ...$this->records->storedValuesFor(Str::singular($name)),
        ];

        return [
            [],
            ...array_map(static fn (string $record): array => [$record], $records),
            ['Made up words'],
            ['made-up'],
        ];
    }

    /**
     * The numbers the rules name as the lowest and the highest.
     *
     * @param  list<string>  $rules
     * @return list<int>
     */
    private static function boundsIn(array $rules): array
    {
        $bounds = [];

        foreach ($rules as $rule) {
            if (preg_match('/^(?:min|max|between):(\d+)/', $rule, $found) === 1) {
                $bounds[] = (int) $found[1];
            }
        }

        return $bounds;
    }

    /**
     * Whether the rules allow the value on its own; a rule that needs the other fields is left to the call.
     *
     * @param  mixed  $value
     * @param  list<mixed>  $rules
     * @return bool
     */
    private static function fits(mixed $value, array $rules): bool
    {
        $own = array_filter($rules, static fn (mixed $rule): bool => ! is_string($rule)
            || ! Str::startsWith($rule, ['required_', 'exclude', 'prohibited', 'same:', 'confirmed']));

        try {
            return Validator::make(['value' => $value], ['value' => array_values($own)])->passes();
        } catch (Throwable) {
            return false;
        }
    }
}
