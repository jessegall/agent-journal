<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tunnels;

use App\Engine\Options\Option;
use Domain\JournalLinks\Dto\TunnelReading;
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

    public function __construct(private readonly TunnelClient $client)
    {
        $this->newest = new TunnelReading(TunnelStatus::Starting);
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
        foreach ($this->client->read(trim($line)) as $reading) {
            $this->follow($reading);
        }
    }

    /**
     * Keeps the reading, with the address of before when it gives none. A tunnel without any address is not open yet.
     */
    private function follow(TunnelReading $reading): void
    {
        $address = $reading->address->orElse($this->newest->address);

        if ($reading->state->is(TunnelStatus::Open) && $address->isEmpty()) {
            return;
        }

        $this->newest = new TunnelReading($reading->state, $address);
    }
}
