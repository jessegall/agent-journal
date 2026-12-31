<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\JournalLinks\Enums\TunnelFault;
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
     * @param  Option<TunnelFault>  $fault  why it is not open
     * @param  bool  $isRemembered  whether the address is one from before, which this run did not print
     */
    public function __construct(
        public readonly TunnelStatus $state,
        public readonly Option $address = new None(),
        public readonly bool $isAddressKept = false,
        public readonly Option $fault = new None(),
        public readonly bool $isRemembered = false,
    ) {}

    /**
     * An open tunnel that gave no new address.
     */
    public static function opened(): self
    {
        return new self(TunnelStatus::Open);
    }

    /**
     * A tunnel that is not open, for the reason.
     */
    public static function closedFor(TunnelFault $fault, TunnelStatus $state = TunnelStatus::Stopped): self
    {
        return new self($state, fault: new Some($fault));
    }

    /**
     * Whether the program had the address open before it ended.
     */
    public function hasOpened(): bool
    {
        return $this->fault->filter(static fn (TunnelFault $fault): bool => $fault->is(TunnelFault::Ended))->isDefined();
    }

    /**
     * Whether the tunnel is past its start.
     */
    public function hasStarted(): bool
    {
        return $this->state->isNot(TunnelStatus::Starting);
    }
}
