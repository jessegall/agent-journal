<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tunnels;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\JournalLinks\Contracts\Tunnel;
use Domain\JournalLinks\Dto\TunnelReading;
use Domain\JournalLinks\Enums\TunnelFault;
use Domain\JournalLinks\Enums\TunnelStatus;
use SensitiveParameter;

/**
 * Reads what the program of one tunnel prints, as it comes in, and keeps only what it says of the tunnel.
 */
final class TunnelLineReader
{
    /**
     * How the tunnel is by the lines so far.
     */
    public private(set) TunnelReading $newest;

    /**
     * The start of a line of which the end is still to come, by the stream it came on.
     *
     * @var array<string, string>
     */
    private array $unfinished = [];

    /**
     * @param  Tunnel  $tunnel
     * @param  Option<string>  $ownAddress  the address the tunnel always has, which holds until its program gives one
     */
    public function __construct(private readonly Tunnel $tunnel, Option $ownAddress = new None())
    {
        $this->newest = new TunnelReading(
            TunnelStatus::Starting,
            $ownAddress,
            $ownAddress->isDefined(),
            isRemembered: $ownAddress->isDefined(),
        );
    }

    /**
     * Reads the lines that are whole now.
     */
    public function record(string $stream, #[SensitiveParameter] string $printed): void
    {
        $text = Option::fromArraysValue($this->unfinished, $stream)
            ->map(static fn (string $start): string => $start.$printed)
            ->getOrElse($printed);

        $lines = explode("\n", $text);

        $this->unfinished[$stream] = array_pop($lines);

        foreach ($lines as $line) {
            $this->read($line);
        }
    }

    /**
     * Whether the newest reading is past the start of the tunnel.
     */
    public function hasStarted(): bool
    {
        return $this->newest->hasStarted();
    }

    /**
     * Reads what is left once the program ended.
     */
    public function finish(): void
    {
        foreach ($this->unfinished as $line) {
            $this->read($line);
        }

        $this->unfinished = [];
    }

    /**
     * Follows what one line says.
     */
    private function read(#[SensitiveParameter] string $line): void
    {
        $isFinal = $this->newest->fault
            ->filter(
                static fn (TunnelFault $fault): bool => $fault->isOneOf(TunnelFault::InUse, TunnelFault::NameTaken),
            )
            ->isDefined();

        if ($isFinal) {
            return;
        }

        foreach ($this->tunnel->read(trim($line)) as $reading) {
            $this->follow($reading);
        }
    }

    /**
     * Keeps the reading, with the address of before when it gives none. A tunnel without any address is not open yet.
     */
    private function follow(TunnelReading $reading): void
    {
        $address = $reading->address->orElse($this->newest->address);
        $isAddressKept = $reading->address->isDefined() ? $reading->isAddressKept : $this->newest->isAddressKept;

        if ($reading->state->is(TunnelStatus::Open) && ($address->isEmpty() || $this->isRememberedAddress($reading))) {
            return;
        }

        $this->newest = new TunnelReading(
            $reading->state,
            $address,
            $isAddressKept,
            $reading->fault,
            $this->isRemembered($reading),
        );
    }

    /**
     * Whether the newest address is only remembered and the reading brings none.
     */
    private function isRememberedAddress(TunnelReading $reading): bool
    {
        return $this->newest->isRemembered && $reading->address->isEmpty();
    }

    /**
     * Whether it is remembered.
     */
    private function isRemembered(TunnelReading $reading): bool
    {
        return $reading->address->isEmpty()
            && ($this->newest->isRemembered || $reading->state->isNot(TunnelStatus::Open));
    }
}
