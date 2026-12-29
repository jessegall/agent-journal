<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tunnels;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Options\Option;
use App\Engine\SignIns\Contracts\SignInLine;
use Domain\JournalLinks\Contracts\Tunnel;
use Domain\JournalLinks\Exceptions\TunnelUnknown;
use Illuminate\Container\Attributes\Scoped;

/**
 * Finds the services that lead an address to this journal: those that come with it, and those an extension brings.
 */
#[Scoped]
final readonly class TunnelFinder
{
    public function __construct(private Journal $journal) {}

    /**
     * Every service, in the order they are offered.
     *
     * @return list<Tunnel>
     */
    public function all(): array
    {
        return $this->journal->extensions()->implementing(Tunnel::class)->make();
    }

    /**
     * The service with the short name; none once its extension is gone.
     *
     * @param  string  $provider
     * @return Option<Tunnel>
     */
    public function find(string $provider): Option
    {
        return Option::fromValue(array_find(
            $this->all(),
            static fn (Tunnel $tunnel): bool => $tunnel->key() === $provider,
        ));
    }

    /**
     * The service with the short name, which has to be there.
     *
     * @param  string  $provider
     * @return Tunnel
     *
     * @throws TunnelUnknown
     */
    public function get(string $provider): Tunnel
    {
        return $this->find($provider)->getOrThrow(TunnelUnknown::named($provider));
    }

    /**
     * The service with the short name, whose sign-in can be taken over from a machine.
     *
     * @param  string  $provider
     * @return Tunnel&SignInLine
     *
     * @throws TunnelUnknown
     */
    public function withLine(string $provider): Tunnel&SignInLine
    {
        $service = $this->get($provider);

        if (! $service instanceof SignInLine) {
            throw TunnelUnknown::named($provider);
        }

        return $service;
    }
}
