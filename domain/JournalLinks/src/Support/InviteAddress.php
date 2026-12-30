<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Support;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\JournalLinks\Exceptions\JournalLinkRefused;
use Domain\JournalLinks\Models\JournalTunnel;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Contracts\Routing\UrlGenerator;

/**
 * The public address of the journal that links are made with: the https domain it is set up on, else that of the
 * tunnel that runs.
 */
#[Scoped]
final readonly class InviteAddress
{
    public function __construct(private PublicAddress $publicAddress, private UrlGenerator $urls) {}

    /**
     * The address as it is, also when no other journal can reach it.
     */
    public function written(): string
    {
        return $this->reachable()->getOrCall($this->publicAddress->written(...));
    }

    /**
     * Whether another journal can reach this one.
     */
    public function isPublic(): bool
    {
        return $this->reachable()->isDefined();
    }

    /**
     * Whether a link made now breaks once the tunnel starts again, as its service gives another address then.
     */
    public function isTemporary(): bool
    {
        return ! $this->publicAddress->isPublic() && $this->servingTunnel()
            ->filter(static fn (JournalTunnel $tunnel): bool => $tunnel->isAddressTemporary())
            ->isDefined();
    }

    /**
     * The whole address of a route, for another journal; refused while this one cannot be reached.
     *
     * @param  string  $route
     * @param  array<string, string>  $parameters
     * @return string
     *
     * @throws JournalLinkRefused
     */
    public function linkTo(string $route, array $parameters): string
    {
        $address = $this->reachable()->getOrCall(static fn (): never => throw JournalLinkRefused::noPublicAddress());

        return rtrim($address, '/').$this->urls->route($route, $parameters, absolute: false);
    }

    /**
     * The address another journal reaches this one at; none while there is none. The domain the journal is set up on
     * comes first, and without one the tunnel that runs.
     *
     * @return Option<string>
     */
    private function reachable(): Option
    {
        if ($this->publicAddress->isPublic()) {
            return new Some($this->publicAddress->written());
        }

        return $this->servingTunnel()->flatMap(static fn (JournalTunnel $tunnel): Option => $tunnel->servingAddress());
    }

    /**
     * The tunnel a link can be made with now.
     *
     * @return Option<JournalTunnel>
     */
    public function servingTunnel(): Option
    {
        return JournalTunnel::query()
            ->chosen()
            ->option()
            ->filter(self::servesAHost(...));
    }

    /**
     * Whether the tunnel serves an address with a host.
     */
    private static function servesAHost(JournalTunnel $tunnel): bool
    {
        return $tunnel->servingAddress()->filter(self::hasHost(...))->isDefined();
    }

    /**
     * Whether the address has a host.
     */
    private static function hasHost(string $address): bool
    {
        return PublicAddress::hostOf($address)->isDefined();
    }
}
