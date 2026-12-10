<?php

declare(strict_types=1);

namespace App\Deprecated\Search\Dtos;

use App\Deprecated\Data\Attributes\Rules\ExternalId;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Dto;
use App\Deprecated\Search\Dtos\HitIdentity;

/**
 * What one hit is, everywhere a search meets it: the source's qualified key, the record's type and id, and the
 * excerpt's location id when the hit is an excerpt. Ties, replays and delivered hits are all judged by it.
 *
 * @deprecated
 */
final class HitIdentity extends Dto
{
    public function __construct(
        public readonly string $sourceKey,
        public readonly string $recordType,
        #[Ulid]
        public readonly string $recordId,
        #[ExternalId('the search source')]
        public readonly string|null $locationId = null,
    ) {}

    /**
     * Below zero when this identity comes first: each part ascending in binary order, an absent location first.
     */
    public function compare(self $other): int
    {
        foreach ([
            strcmp($this->sourceKey, $other->sourceKey),
            strcmp($this->recordType, $other->recordType),
            strcmp($this->recordId, $other->recordId),
        ] as $order) {
            if ($this->hasDifferentOrder($order)) {
                return $order;
            }
        }

        return $this->compareLocation($other);
    }

    public function equals(self $other): bool
    {
        return $this->compare($other) === 0;
    }

    /**
     * The identity as one text, for keying maps and sets: its parts joined by a byte no part holds.
     */
    public function key(): string
    {
        return implode("\0", [$this->sourceKey, $this->recordType, $this->recordId, (string) $this->locationId]);
    }

    private function compareLocation(self $other): int
    {
        if ($this->sharesLocation($other)) {
            return 0;
        }

        if ($this->locationId === null) {
            return -1;
        }

        if ($other->locationId === null) {
            return 1;
        }

        return strcmp($this->locationId, $other->locationId) <=> 0;
    }

    private function sharesLocation(HitIdentity $other): bool
    {
        return $this->locationId === $other->locationId;
    }

    private function hasDifferentOrder(int $order): bool
    {
        return $order !== 0;
    }
}
