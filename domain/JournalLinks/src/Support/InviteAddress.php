<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Support;

use App\Engine\Options\Option;
use Domain\JournalLinks\Exceptions\JournalLinkRefused;
use Domain\JournalLinks\Models\JournalTunnel;
use Illuminate\Contracts\Routing\UrlGenerator;
use Illuminate\Container\Attributes\Scoped;

/**
 * The address the links of invites are made with: that of the tunnel while it is open, else the public address of the
 * journal itself.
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
        return $this->openTunnel()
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
     * The address another journal reaches this one at; none while there is none.
     *
     * @return Option<string>
     */
    private function reachable(): Option
    {
        $public = Option::when($this->publicAddress->isPublic(), $this->publicAddress->written());

        return $this->openTunnel()
            ->flatMap(static fn (JournalTunnel $tunnel): Option => $tunnel->openAddress())
            ->orElse($public);
    }

    /**
     * The tunnel that is open now.
     *
     * @return Option<JournalTunnel>
     */
    private function openTunnel(): Option
    {
        return JournalTunnel::query()
            ->chosen()
            ->option()
            ->filter(static fn (JournalTunnel $tunnel): bool => $tunnel->openAddress()->isDefined());
    }
}
