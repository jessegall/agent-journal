<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Support\Share;

use App\Deprecated\Sharing\Exceptions\ShareReadRefused;
use App\Deprecated\Sharing\Exceptions\UnknownShareRecordType;
use App\Deprecated\Sharing\Exceptions\UnknownShareRelation;
use App\Deprecated\Support\Data\RecordIdentity;
use Illuminate\Validation\ValidationException;
use App\Deprecated\Sharing\Support\Share\ShareRecordRegistry;
use App\Deprecated\Sharing\Support\Share\ShareReadHop;

/**
 * The way a public read goes from the shared root: at most four steps, each a relation the record of that step
 * declares and the record it leads to by link alias and ULID, written as relation/alias/id per step. A record is
 * never visited twice; user numbers are not part of a path.
 *
 * @deprecated
 */
final readonly class ShareReadPath
{
    public const int MOST_HOPS = 4;

    /**
     * @param  list<ShareReadHop>  $hops
     */
    private function __construct(
        public string $text,
        public array $hops,
    ) {}

    /**
     * Reads the path after the token, checking every step against the relations each record type declared at boot.
     *
     * @throws ShareReadRefused when the path is malformed, too deep or circular
     * @throws UnknownShareRelation when a step follows a relation its record does not declare
     * @throws UnknownShareRecordType when a step's record type is not shareable
     */
    public static function parse(string $text, RecordIdentity $root, ShareRecordRegistry $records): self
    {
        $segments = self::segments($text);

        if (self::hasIncompleteHops($segments)) {
            throw ShareReadRefused::malformedPath();
        }

        $steps = array_chunk($segments, 3);

        if (self::exceedsHopLimit($steps)) {
            throw ShareReadRefused::tooDeep(self::MOST_HOPS);
        }

        $hops = self::hopsFor($steps, $root, $records);

        return new self(implode('/', $segments), $hops);
    }

    /**
     * The record the path ends at: the root for an empty path.
     */
    public function target(RecordIdentity $root): RecordIdentity
    {
        if (! $this->hasScopeChanges()) {
            return $root;
        }

        return $this->hops[array_key_last($this->hops)]->target;
    }

    /**
     * @throws ShareReadRefused
     */
    private static function identity(string $alias, string $id): RecordIdentity
    {
        try {
            return RecordIdentity::read($alias, $id);
        } catch (ValidationException $cause) {
            throw ShareReadRefused::malformedPath(previous: $cause);
        }
    }

    /**
     * @return list<string>
     */
    private static function segments(string $text): array
    {
        if (! self::hasText($text)) {
            return [];
        }

        return explode('/', trim($text, '/'));
    }

    /**
     * @param  list<list<string>>  $steps
     * @return list<ShareReadHop>
     */
    private static function hopsFor(array $steps, RecordIdentity $root, ShareRecordRegistry $records): array
    {
        $hops = [];
        $visited = [$root];
        $from = $root;

        foreach ($steps as [$relation, $alias, $id]) {
            $records->relation($from->type, $relation);
            $target = self::identity($alias, $id);

            foreach ($visited as $seen) {
                if ($seen->isSameAs($target)) {
                    throw ShareReadRefused::circular();
                }
            }

            $hops[] = new ShareReadHop($relation, $target);
            $visited[] = $target;
            $from = $target;
        }

        return $hops;
    }

    /** @phpstan-assert-if-true !array{} $this->hops */
    private function hasScopeChanges(): bool
    {
        return $this->hops !== [];
    }

    /** @phpstan-assert-if-true !'' $text */
    private static function hasText(string $text): bool
    {
        return $text !== '';
    }

    /** @param  array<array-key, mixed>  $segments */
    private static function hasIncompleteHops(array $segments): bool
    {
        return count($segments) % 3 !== 0;
    }

    /** @param  array<array-key, mixed>  $steps */
    private static function exceedsHopLimit(array $steps): bool
    {
        return count($steps) > self::MOST_HOPS;
    }
}
