<?php

declare(strict_types=1);

namespace App\Engine\Storage\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Storage\Enums\StorageKind;
use Carbon\CarbonImmutable;

/**
 * What one part of the journal takes of one kind, as it was measured.
 */
final class StorageShare extends JournalDto
{
    /**
     * @param  StorageKind  $kind
     * @param  int  $bytes
     * @param  CarbonImmutable  $measuredAt
     * @param  Option<string>  $href  the page that shows what the share holds
     * @param  int  $clearableBytes
     * @param  bool  $isOnServer
     */
    public function __construct(
        public readonly StorageKind $kind,
        public readonly int $bytes,
        public readonly CarbonImmutable $measuredAt,
        public readonly Option $href = new None(),
        public readonly int $clearableBytes = 0,
        public readonly bool $isOnServer = true,
    ) {}

    /**
     * The share of the kind measured now.
     */
    public static function measuredNow(StorageKind $kind, int $bytes, int $clearableBytes = 0): self
    {
        return new self($kind, $bytes, CarbonImmutable::now(), clearableBytes: $clearableBytes);
    }
}
