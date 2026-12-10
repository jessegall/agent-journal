<?php

declare(strict_types=1);

namespace App\Deprecated\Support;

use App\Deprecated\Http\Exceptions\InvalidRecordReference;
use Illuminate\Support\Str;
use App\Deprecated\Support\RecordReference;

/**
 * A record as users name it: its type and its number, and for a record numbered within a parent the parent's
 * reference too, such as 'plan 12, phase 2'. One parser reads every number users type.
 *
 * @deprecated
 */
final readonly class RecordReference
{
    private function __construct(public string $type, public int $number, public RecordReference|null $parent = null) {}

    /**
     * A record numbered across the journal, such as task 47.
     */
    public static function of(string $type, int $number): self
    {
        return new self($type, $number);
    }

    /**
     * A record numbered across the journal, its number still written as text, such as task and "47".
     *
     * @throws InvalidRecordReference
     */
    public static function ofWrittenNumber(string $type, string $number): self
    {
        return self::of($type, self::number($number));
    }

    /**
     * A record numbered within its parent, such as phase 2 of plan 12.
     */
    public static function within(self $parent, string $type, int $number): self
    {
        return new self($type, $number, $parent);
    }

    /**
     * Reads 'plan 12' or 'task 47'; a phase is read with its plan through within().
     *
     * @throws InvalidRecordReference
     */
    public static function parse(string $text): self
    {
        $hasRecordReference = preg_match('/^([a-z][a-z-]*) (\S+)$/', $text, $pieces) === 1;

        if (! $hasRecordReference) {
            throw InvalidRecordReference::unreadable($text);
        }

        return self::ofWrittenNumber($pieces[1], $pieces[2]);
    }

    /**
     * A record number: a positive whole number within the signed bigint range, written without sign, leading zeros,
     * exponent or spaces.
     *
     * @throws InvalidRecordReference
     */
    public static function number(string $text): int
    {
        if (! self::isNumber($text)) {
            throw InvalidRecordReference::number($text);
        }

        return (int) $text;
    }

    /**
     * Whether the text is a record number: positive decimal digits with no leading zero that fit in an integer.
     */
    public static function isNumber(string $text): bool
    {
        $isPositiveNumber = preg_match('/^[1-9][0-9]{0,18}$/', $text) === 1;

        return $isPositiveNumber && (strlen($text) < 19 || strcmp($text, (string) PHP_INT_MAX) <= 0);
    }

    public static function idOrNumber(string $text): int|string
    {
        if (Str::isUlid($text)) {
            return strtolower($text);
        }

        return self::number($text);
    }

    /**
     * How users read it, such as 'plan 12', or 'plan 12, phase 2' for a record within a parent.
     */
    public function label(): string
    {
        $label = "{$this->type} {$this->number}";

        if ($this->parent === null) {
            return $label;
        }

        return "{$this->parent->label()}, {$label}";
    }
}
