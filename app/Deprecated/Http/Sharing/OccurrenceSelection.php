<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Sharing;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\OptionalProp;

/**
 * The props of the panel occurrences a visit names: one dot-free key per validated record, built from a type prefix
 * and the record's own id, each read only when selected. A list past the most occurrences or holding anything but
 * record ids declares nothing.
 *
 * @deprecated
 */
final readonly class OccurrenceSelection
{
    public const int MOST_OCCURRENCES = 20;

    public function __construct(private Request $request) {}

    /**
     * One key per record id the visit lists under the field, each reading that record.
     *
     * @param  Closure(string): mixed  $read
     * @return array<string, OptionalProp>
     */
    public function ofRecords(string $prefix, string $field, Closure $read): array
    {
        $props = [];

        foreach ($this->recordIds($field, 1) as $id) {
            $props[self::keyOf($prefix, $id)] = new OptionalProp(fn (): mixed => $read($id));
        }

        return $props;
    }

    /**
     * One key per pair of record ids the visit lists under the field, as "<first>_<second>", each reading that pair.
     *
     * @param  Closure(string, string): mixed  $read
     * @return array<string, OptionalProp>
     */
    public function ofPairs(string $prefix, string $field, Closure $read): array
    {
        $props = [];

        foreach ($this->recordIds($field, 2) as $pair) {
            $props[self::keyOf($prefix, $pair)] = new OptionalProp(fn (): mixed => $read(...explode('_', $pair)));
        }

        return $props;
    }

    /**
     * The record ids the visit lists under the field, admitted as ofRecords admits them.
     *
     * @return list<string>
     */
    public function listedIds(string $field): array
    {
        return $this->recordIds($field, 1);
    }

    /**
     * The key an occurrence's value comes back under.
     */
    public static function keyOf(string $prefix, string $id): string
    {
        return $prefix.'_'.$id;
    }

    /**
     * The record ids the visit lists under the field, each made of that many ids joined by an underscore; none when
     * the list is too long or holds anything else.
     *
     * @return list<string>
     */
    private function recordIds(string $field, int $count): array
    {
        $listed = array_values($this->request->array($field));

        if (! self::isAdmittedList($listed, $count)) {
            return [];
        }

        return array_values(array_unique($listed));
    }

    /**
     * @param  list<mixed>  $listed
     */
    private static function isAdmittedList(array $listed, int $count): bool
    {
        if (self::isTooLong($listed)) {
            return false;
        }

        foreach ($listed as $entry) {
            if (! self::isRecordId($entry, $count)) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  list<mixed>  $listed
     */
    private static function isTooLong(array $listed): bool
    {
        return count($listed) > self::MOST_OCCURRENCES;
    }

    private static function isRecordId(mixed $entry, int $count): bool
    {
        if (! is_string($entry)) {
            return false;
        }

        $ids = explode('_', $entry);

        return count($ids) === $count && array_all($ids, Str::isUlid(...));
    }
}
