<?php

declare(strict_types=1);

namespace App\Deprecated\Mcp\Support;

use App\Deprecated\Mcp\Exceptions\ContinuationInvalid;
use App\Deprecated\Mcp\Exceptions\ToolArgumentInvalid;
use App\Deprecated\Mcp\Exceptions\ToolArgumentUnknown;
use App\Deprecated\Sessions\Support\StartProfileKey;
use App\Deprecated\Support\RecordReference;
use BackedEnum;
use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Mcp\Request;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Dto;
use Spatie\LaravelData\Exceptions\CannotCreateData;

/**
 * The arguments of one tool call, holding only fields its tool declares, read through typed getters, or whole by a
 * value class made from them.
 *
 * @implements Arrayable<string, mixed>
 *
 * @deprecated
 */
final readonly class ToolArgumentSet implements Arrayable
{
    /**
     * The first-page arguments a continuation replaces; it carries their values itself.
     */
    private const string STATES = 'states';

    private const array FIRST_PAGE_FILTERS = [
        'page',
        'per_page',
        'after_id',
        'limit',
        'search',
        'state',
        'states',
        'view',
        'query',
        'types',
        'section',
        'line_start',
        'line_end',
        'character_offset',
        'revision',
    ];

    /**
     * @param  array<string, mixed>  $arguments
     */
    private function __construct(public array $arguments) {}

    /**
     * @param  array<string, mixed>  $filters
     */
    public static function fromPageFilters(array $filters): self
    {
        return new self($filters);
    }

    /**
     * The request's arguments, refused when one is not among the tool's declared fields.
     *
     * @param  list<string>  $fields
     *
     * @throws ToolArgumentUnknown
     */
    public static function read(string $tool, Request $request, array $fields): self
    {
        return self::within($tool, $request->all(), $fields);
    }

    /**
     * @param  list<string>  $fields
     */
    public static function query(string $resource, Request $request, array $fields): self
    {
        parse_str((string) parse_url((string) $request->uri(), PHP_URL_QUERY), $query);

        return self::within($resource, $query, $fields);
    }

    public static function uriId(Request $request): string
    {
        $path = (string) parse_url((string) $request->uri(), PHP_URL_PATH);

        return new self(['id' => basename($path)])->ulid('id');
    }

    /**
     * @param  array<array-key, mixed>  $arguments
     * @param  list<string>  $fields
     */
    private static function within(string $context, array $arguments, array $fields): self
    {
        $declared = [];

        foreach ($arguments as $name => $argument) {
            if (self::hasUnrecognizedField($name, $fields)) {
                throw ToolArgumentUnknown::for($context, (string) $name);
            }

            $declared[$name] = $argument;
        }

        return new self($declared);
    }

    /**
     * The arguments as the call sent them, for a value class made from them whole.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return $this->arguments;
    }

    /**
     * @param  list<string>  $fields
     */
    public function object(string $name, array $fields): self
    {
        $argument = $this->objectArgument($name);

        return self::within($name, $argument, $fields);
    }

    /**
     * @param  list<string>  $fields
     */
    public function optionalObject(string $name, array $fields): self|null
    {
        if ($this->hasArgument($name)) {
            return $this->object($name, $fields);
        }

        return null;
    }

    /**
     * A data value given as an object, such as a reader definition, validated by its attributes and built.
     *
     * @template T of Data
     *
     * @param  class-string<T>  $type
     * @return T
     *
     * @throws ToolArgumentInvalid
     */
    public function data(string $name, string $type): Data
    {
        $argument = $this->objectArgument($name);

        try {
            return $type::validateAndCreate($argument);
        } catch (CannotCreateData|ValidationException $unreadable) {
            throw ToolArgumentInvalid::for($name, "an object of {$type}'s fields", $unreadable);
        }
    }

    public function ulid(string $name): string
    {
        return self::normalisedUlid($name, $this->text($name));
    }

    public function optionalUlid(string $name): string|null
    {
        if ($this->hasArgument($name)) {
            return $this->ulid($name);
        }

        return null;
    }

    /**
     * A record's number or id as the text a command takes it in.
     *
     * @throws ToolArgumentInvalid
     */
    public function recordReferenceText(string $name): string
    {
        return (string) $this->recordReference($name);
    }

    public function recordReference(string $name): int|string
    {
        $argument = $this->arguments[$name] ?? null;

        if ($this->isArgumentInteger($argument)) {
            return $this->positiveInteger($name);
        }

        if ($this->isNumberReference($argument)) {
            return (int) $argument;
        }

        return $this->ulid($name);
    }

    /**
     * @return list<string>
     */
    public function optionalList(string $name): array
    {
        if ($this->hasArgument($name)) {
            return $this->list($name);
        }

        return [];
    }

    /**
     * @return non-empty-list<string>
     */
    public function ulids(string $name): array
    {
        $ids = $this->list($name);

        if ($this->isEmptyList($ids)) {
            throw ToolArgumentInvalid::for($name, 'at least one ULID');
        }

        return array_map(fn (string $id) => self::normalisedUlid($name, $id), $ids);
    }

    /**
     * A list of objects, each built into the value class named, such as each memory's id and new weight.
     *
     * @template T of Dto
     *
     * @param  class-string<T>  $type
     * @return non-empty-list<T>
     *
     * @throws ToolArgumentInvalid
     */
    public function valueList(string $name, string $type): array
    {
        $argument = $this->arguments[$name] ?? null;

        if (! $this->isNonEmptyList($argument)) {
            throw ToolArgumentInvalid::for($name, 'a list of objects');
        }

        try {
            return array_map($type::validateAndCreate(...), $argument);
        } catch (CannotCreateData|ValidationException $unreadable) {
            throw ToolArgumentInvalid::for($name, "objects of {$type}'s fields", $unreadable);
        }
    }

    private static function normalisedUlid(string $name, string $id): string
    {
        if (! Str::isUlid($id)) {
            throw ToolArgumentInvalid::for($name, 'a ULID');
        }

        return strtolower($id);
    }

    /**
     * The continuation the caller sent instead of first-page filters, or null on a first-page read.
     *
     * @throws ContinuationInvalid
     * @throws ToolArgumentInvalid
     */
    public function continuation(): string|null
    {
        if (! $this->hasArgument('continuation')) {
            return null;
        }

        foreach (self::FIRST_PAGE_FILTERS as $filter) {
            if ($this->hasArgument($filter)) {
                throw ContinuationInvalid::withFilters($filter);
            }
        }

        return $this->text('continuation');
    }

    /**
     * @throws ToolArgumentInvalid
     */
    public function positiveInteger(string $name, int $largest = PHP_INT_MAX): int
    {
        $argument = $this->arguments[$name] ?? null;

        if (! $this->isPositiveWithinLimit($argument, $largest)) {
            $expected = $this->expected($largest);

            throw ToolArgumentInvalid::for($name, $expected);
        }

        return $argument;
    }

    /**
     * A whole number that may be zero, such as a version the caller read.
     *
     * @throws ToolArgumentInvalid
     */
    public function wholeNumber(string $name): int
    {
        $argument = $this->arguments[$name] ?? null;

        if (! $this->isWholeNumber($argument)) {
            throw ToolArgumentInvalid::for($name, 'a whole number of at least 0');
        }

        return $argument;
    }

    public function optionalWholeNumber(string $name): int|null
    {
        if ($this->hasArgument($name)) {
            return $this->wholeNumber($name);
        }

        return null;
    }

    public function wholeNumberOr(string $name, int $default): int
    {
        if ($this->hasArgument($name)) {
            return $this->wholeNumber($name);
        }

        return $default;
    }

    /**
     * The whole number the caller sent, or the tool's default when it sent none.
     *
     * @throws ToolArgumentInvalid
     */
    public function positiveIntegerOr(string $name, int $default, int $largest = PHP_INT_MAX): int
    {
        if ($this->hasArgument($name)) {
            return $this->positiveInteger($name, $largest);
        }

        return $default;
    }

    /**
     * @throws ToolArgumentInvalid
     */
    public function text(string $name): string
    {
        $argument = $this->arguments[$name] ?? null;

        if (! $this->isArgumentText($argument)) {
            throw ToolArgumentInvalid::for($name, 'text');
        }

        return $argument;
    }

    /**
     * The profile the caller names by its key, in the argument every profile tool calls profile.
     *
     * @throws ToolArgumentInvalid
     */
    public function profileKey(): StartProfileKey
    {
        return StartProfileKey::fromString($this->text('profile'));
    }

    /**
     * Whether the caller set a true/false argument; leaving it out is false.
     *
     * @throws ToolArgumentInvalid
     */
    public function flag(string $name): bool
    {
        if (! $this->hasArgument($name)) {
            return false;
        }

        if (! $this->hasBooleanArgument($name)) {
            throw ToolArgumentInvalid::for($name, 'true or false');
        }

        return $this->arguments[$name];
    }

    /**
     * The whole number the caller sent, or null when it sent none.
     *
     * @throws ToolArgumentInvalid
     */
    public function optionalPositiveInteger(string $name): int|null
    {
        if (! $this->hasArgument($name)) {
            return null;
        }

        if (! $this->hasIntegerArgument($name)) {
            throw ToolArgumentInvalid::for($name, 'a whole number');
        }

        return $this->arguments[$name];
    }

    /**
     * A data value given as an object, or none when the argument was left out.
     *
     * @template T of Data
     *
     * @param  class-string<T>  $type
     * @return T|null
     *
     * @throws ToolArgumentInvalid
     */
    public function optionalData(string $name, string $type): Data|null
    {
        if (($this->arguments[$name] ?? null) === null) {
            return null;
        }

        return $this->data($name, $type);
    }

    public function optionalString(string $name): string|null
    {
        if (($this->arguments[$name] ?? null) === null) {
            return null;
        }

        return $this->text($name);
    }

    /**
     * @return list<string>
     *
     * @throws ToolArgumentInvalid
     */
    public function list(string $name): array
    {
        $argument = $this->arguments[$name] ?? null;

        if (! $this->isTextList($argument)) {
            throw ToolArgumentInvalid::for($name, 'a list of texts');
        }

        return $argument;
    }

    /**
     * The values of the states argument, each a case of the enum; a list the caller left out is empty.
     *
     * @template T of BackedEnum
     *
     * @param  class-string<T>  $type
     * @return list<string>
     *
     * @throws ToolArgumentInvalid
     */
    public function stateValues(string $type): array
    {
        if (! $this->hasArgument(self::STATES)) {
            return [];
        }

        $caseNames = $this->list(self::STATES);

        foreach ($caseNames as $argument) {
            if ($type::tryFrom($argument) === null) {
                throw ToolArgumentInvalid::for(self::STATES, 'a list of '.self::valuesOf($type));
            }
        }

        return $caseNames;
    }

    /**
     * A text argument that must be one of the values given.
     *
     * @param  list<string>  $values
     *
     * @throws ToolArgumentInvalid
     */
    public function oneOf(string $name, array $values): string
    {
        $argument = $this->arguments[$name] ?? null;

        if (! $this->isAllowedChoice($argument, $values)) {
            throw ToolArgumentInvalid::for($name, 'one of '.implode(', ', $values));
        }

        return $argument;
    }

    /**
     * @template T of BackedEnum
     *
     * @param  class-string<T>  $type
     * @return T
     *
     * @throws ToolArgumentInvalid
     */
    public function enum(string $name, string $type): BackedEnum
    {
        $argument = $this->arguments[$name] ?? null;
        $expected = 'one of '.self::valuesOf($type);

        if ($this->hasInvalidReference($argument)) {
            throw ToolArgumentInvalid::for($name, $expected);
        }

        return $type::tryFrom($argument) ?? throw ToolArgumentInvalid::for($name, $expected);
    }

    /**
     * @template T of BackedEnum
     *
     * @param  T  $default
     * @return T
     */
    public function enumOr(string $name, BackedEnum $default): BackedEnum
    {
        if ($this->hasArgument($name)) {
            return $this->enum($name, $default::class);
        }

        return $default;
    }

    /**
     * @template T of BackedEnum
     *
     * @param  class-string<T>  $type
     * @return T|null
     */
    public function optionalEnum(string $name, string $type): BackedEnum|null
    {
        if ($this->hasArgument($name)) {
            return $this->enum($name, $type);
        }

        return null;
    }

    /**
     * @param  class-string<BackedEnum>  $type
     */
    private static function valuesOf(string $type): string
    {
        return implode(', ', array_map(fn (BackedEnum $case) => (string) $case->value, $type::cases()));
    }

    private function expected(int $largest): string
    {
        if ($largest === PHP_INT_MAX) {
            return 'a whole number of at least 1';
        }

        return "a whole number from 1 to {$largest}";
    }

    /**
     * The argument as the fields of an object, refused when it is anything else.
     *
     * @return array<string, mixed>
     *
     * @throws ToolArgumentInvalid
     */
    private function objectArgument(string $name): array
    {
        $argument = $this->arguments[$name] ?? null;

        if (! $this->isObjectArgument($argument)) {
            throw ToolArgumentInvalid::for($name, 'an object');
        }

        return $argument;
    }

    /** @phpstan-assert-if-true int $argument */
    private function isArgumentInteger(mixed $argument): bool
    {
        return is_int($argument);
    }

    private function isNumberReference(mixed $argument): bool
    {
        return is_string($argument) && RecordReference::isNumber($argument);
    }

    /** @phpstan-assert-if-true =non-empty-list<mixed> $argument */
    private function isNonEmptyList(mixed $argument): bool
    {
        return is_array($argument) && $argument !== [] && array_is_list($argument);
    }

    /** @phpstan-assert-if-true =positive-int $argument */
    private function isPositiveWithinLimit(mixed $argument, int $largest): bool
    {
        return is_int($argument) && $argument >= 1 && $argument <= $largest;
    }

    /** @phpstan-assert-if-true non-negative-int $argument */
    private function isWholeNumber(mixed $argument): bool
    {
        return is_int($argument) && $argument >= 0;
    }

    /** @phpstan-assert-if-true list<string> $argument */
    private function isTextList(mixed $argument): bool
    {
        return is_array($argument) && array_is_list($argument) && array_filter($argument, is_string(...)) === $argument;
    }

    /**
     * @param  list<string>  $values
     *
     * @phpstan-assert-if-true =string $argument
     */
    private function isAllowedChoice(mixed $argument, array $values): bool
    {
        return is_string($argument) && in_array($argument, $values, true);
    }

    /** @phpstan-assert-if-true =array<string, mixed> $argument */
    private function isObjectArgument(mixed $argument): bool
    {
        return is_array($argument) && ! array_is_list($argument);
    }

    /** @phpstan-assert-if-true string $argument */
    private function isArgumentText(mixed $argument): bool
    {
        return is_string($argument);
    }

    private function hasArgument(string $name): bool
    {
        return array_key_exists($name, $this->arguments);
    }

    /**
     * @param  array<array-key, mixed>  $fields
     *
     * @phpstan-assert-if-false =string $name
     */
    private static function hasUnrecognizedField(mixed $name, array $fields): bool
    {
        return ! is_string($name) || ! in_array($name, $fields, true);
    }

    private function hasBooleanArgument(string $name): bool
    {
        return is_bool($this->arguments[$name]);
    }

    private function hasIntegerArgument(string $name): bool
    {
        return is_int($this->arguments[$name]);
    }

    /** @phpstan-assert-if-true !=string $argument */
    private function hasInvalidReference(mixed $argument): bool
    {
        return ! is_string($argument) && ! is_int($argument);
    }

    /**
     * @param  array<array-key, mixed>  $values
     *
     * @phpstan-assert-if-false !array{} $values
     */
    private function isEmptyList(array $values): bool
    {
        return $values === [];
    }
}
