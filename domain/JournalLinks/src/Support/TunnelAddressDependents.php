<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Support;

use App\Engine\Domains\Contracts\Journal;
use Domain\JournalLinks\Contracts\TunnelAddressDependent;
use Illuminate\Container\Attributes\Scoped;

/**
 * Everything other domains keep at the address of the tunnel.
 */
#[Scoped]
final readonly class TunnelAddressDependents
{
    public function __construct(private Journal $journal) {}

    /**
     * Ends all of it.
     */
    public function end(): void
    {
        foreach ($this->all() as $dependent) {
            $dependent->end();
        }
    }

    /**
     * Holds all of it.
     */
    public function pause(): void
    {
        foreach ($this->all() as $dependent) {
            $dependent->pause();
        }
    }

    /**
     * How many there are.
     */
    public function count(): int
    {
        return array_sum(
            array_map(static fn (TunnelAddressDependent $dependent): int => $dependent->count(), $this->all()),
        );
    }

    /**
     * The domains that keep something.
     *
     * @return list<TunnelAddressDependent>
     */
    private function all(): array
    {
        return $this->journal->extensions()->implementing(TunnelAddressDependent::class)->make();
    }
}
