<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\JournalLinks\Enums\TunnelStatus;

/**
 * How a tunnel is by what its program printed, with the address it gave when it gave one, and whether the service gives
 * the same one each time.
 */
final class TunnelReading extends JournalDto
{
    /**
     * @param  TunnelStatus  $state
     * @param  Option<string>  $address
     * @param  bool  $isAddressKept
     */
    public function __construct(
        public readonly TunnelStatus $state,
        public readonly Option $address = new None(),
        public readonly bool $isAddressKept = false,
    ) {}
}
