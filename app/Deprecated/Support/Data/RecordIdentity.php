<?php

declare(strict_types=1);

namespace App\Deprecated\Support\Data;

use App\Deprecated\Actors\Concerns\ComparesTypeAndId;
use App\Deprecated\Bus\Support\Validation\ValidationOnRead;
use App\Deprecated\Models\Support\Contracts\Identifiable;
use App\Deprecated\Sharing\Exceptions\InvalidRecordIdentity;
use Spatie\LaravelData\Attributes\Validation\Regex;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;

/**
 * A record by its link alias, such as tasks.task, and its ULID. Whether the alias is registered is checked when
 * the record is resolved, not here.
 *
 * @deprecated
 */
#[ValidationOnRead]
final class RecordIdentity extends Data implements Identifiable
{
    use ComparesTypeAndId;

    private const string ALIAS_PATTERN = '/^[a-z][a-z0-9_-]*(?:\.[a-z][a-z0-9_-]*)+$/';

    public function __construct(
        #[Regex(self::ALIAS_PATTERN)]
        public readonly string $type,
        #[Ulid]
        public readonly string $id,
    ) {}

    /**
     * The identity a caller named, refused unless its type is a record alias and its id a ULID.
     */
    public static function read(string $type, string $id): self
    {
        return self::validateAndCreate(['type' => $type, 'id' => $id]);
    }

    public static function of(Identifiable $record): self
    {
        if (self::isRecordIdentity($record)) {
            return $record;
        }

        return new self($record->identityType(), $record->identityId());
    }

    public function identityType(): string
    {
        return $this->type;
    }

    public function identityId(): string
    {
        return $this->id;
    }

    /**
     * The record as one text, its type and id joined by a colon, as a start keeps its owner's work.
     */
    public function reference(): string
    {
        return "{$this->type}:{$this->id}";
    }

    /**
     * The records once each, ordered by their reference, so writers that lock them take the same order.
     *
     * @param  list<self>  $records
     * @return list<self>
     */
    public static function distinctInOrder(array $records): array
    {
        $byReference = [];

        foreach ($records as $record) {
            $byReference[$record->reference()] = $record;
        }

        ksort($byReference);

        return array_values($byReference);
    }

    /**
     * The records whose id is among the found ones, in their own order.
     *
     * @param  list<self>  $records
     * @param  array<mixed>  $found  the ids a query found, as it plucked them
     * @return list<self>
     */
    public static function among(array $records, array $found): array
    {
        $matching = array_filter($records, fn (self $record) => in_array($record->id, $found, true));

        return array_values($matching);
    }

    /**
     * The records grouped by their type, each group in the order given.
     *
     * @param  list<self>  $records
     * @return array<string, list<self>>
     */
    public static function groupedByType(array $records): array
    {
        $grouped = [];

        foreach ($records as $record) {
            $grouped[$record->type][] = $record;
        }

        return $grouped;
    }

    public static function assertKnownType(string $type): void
    {
        if (self::isRecordAlias($type)) {
            throw InvalidRecordIdentity::forType($type);
        }
    }

    private static function isRecordAlias(string $type): bool
    {
        return preg_match(self::ALIAS_PATTERN, $type) !== 1;
    }

    /** @phpstan-assert-if-true self $record */
    private static function isRecordIdentity(Identifiable $record): bool
    {
        return $record instanceof self;
    }
}
