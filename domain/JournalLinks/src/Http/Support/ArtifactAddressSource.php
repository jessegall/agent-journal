<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Http\Support;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Data\PageActionData;
use App\Http\Support\OwnerCheck;
use Carbon\CarbonImmutable;
use Domain\Artifacts\ArtifactsDomain;
use Domain\Artifacts\Contracts\ArtifactLinkAddress;
use Domain\Artifacts\Dto\LinkAddress;
use Domain\Artifacts\Enums\LinkDoor;
use Domain\Artifacts\Http\Data\ArtifactShareData;
use Domain\Artifacts\Http\Data\ArtifactTunnelData;
use Domain\JournalLinks\Contracts\Tunnel;
use Domain\JournalLinks\Dto\AddressUsage;
use Domain\JournalLinks\Enums\TunnelServiceStatus;
use Domain\JournalLinks\Http\Settings\TunnelsSection;
use Domain\JournalLinks\Models\JournalTunnel;
use Domain\JournalLinks\Support\InviteAddress;
use Domain\JournalLinks\Support\PublicAddress;
use Domain\JournalLinks\Tunnels\TunnelFinder;
use Override;

/**
 * The public address of the journal for links to artifacts.
 */
#[RequiresOptionalDomain(ArtifactsDomain::class)]
final readonly class ArtifactAddressSource implements ArtifactLinkAddress
{
    public function __construct(
        private InviteAddress $address,
        private TunnelFinder $services,
        private TunnelServiceReader $offers,
        private AddressedChatReader $chats,
        private OwnerCheck $owner,
        private PublicAddress $own,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function read(): ArtifactShareData
    {
        if ($this->address->isPublic()) {
            return new ArtifactShareData(new Some($this->address->written()), [], new None());
        }

        if (! $this->owner->passes()) {
            return new ArtifactShareData(new None(), [], new Some(__('journal-links.tunnels.ask_owner')));
        }

        return new ArtifactShareData(new None(), $this->tunnels(), new None(), new Some(route(TunnelsSection::ROUTE)));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function standing(): Option
    {
        if ($this->own->isPublic()) {
            return $this->own->host()->map(static fn (string $host): LinkAddress => new LinkAddress(
                "https://{$host}",
                LinkDoor::Direct,
            ));
        }

        return $this->address->servingTunnel()->flatMap($this->addressOf(...));
    }

    /**
     * The address of a tunnel that serves one now, with when it was last seen.
     *
     * @param  JournalTunnel  $tunnel
     * @return Option<LinkAddress>
     */
    private function addressOf(JournalTunnel $tunnel): Option
    {
        $seenAt = $tunnel->seen_at->map(static fn (string $at): CarbonImmutable => CarbonImmutable::parse($at));

        return $tunnel->servingAddress()->flatMap(PublicAddress::hostOf(...))
            ->map(static fn (string $host): LinkAddress => new LinkAddress("https://{$host}", LinkDoor::Tunnel, $seenAt));
    }

    /**
     * The services somebody signed in to and those that are off; a single one to set up while there is neither.
     *
     * @return list<ArtifactTunnelData>
     */
    private function tunnels(): array
    {
        $tunnels = JournalTunnel::query()->get()->toBase()->keyBy('provider');
        $chosen = Option::fromValue($tunnels->firstWhere('is_chosen', true));
        $chats = $this->chats->read();
        $shown = [];

        foreach ($this->services->all() as $service) {
            $tunnel = Option::fromValue($tunnels->get($service->key()));
            $status = TunnelServiceStatus::of($tunnel);

            if ($status->is(TunnelServiceStatus::SignedOut)) {
                continue;
            }

            $shown[] = $this->tunnelOf($service, $status, $chats, $tunnel, $chosen);
        }

        return $shown;
    }

    /**
     * One service as the dialog shows it.
     *
     * @param  Tunnel  $service
     * @param  TunnelServiceStatus  $status
     * @param  AddressUsage  $chats
     * @param  Option<JournalTunnel>  $tunnel
     * @param  Option<JournalTunnel>  $chosen
     * @return ArtifactTunnelData
     */
    private function tunnelOf(
        Tunnel $service,
        TunnelServiceStatus $status,
        AddressUsage $chats,
        Option $tunnel = new None(),
        Option $chosen = new None(),
    ): ArtifactTunnelData {
        $action = $this->offers->offer($service, $chats, $tunnel, $chosen);
        $settings = route(TunnelsSection::ROUTE);

        if ($status->is(TunnelServiceStatus::NeedsUser)) {
            $action = new Some(PageActionData::visit(__('journal-links.tunnels.sign_in_again'), $settings));
        }

        return new ArtifactTunnelData(
            $service->key(),
            $service->name(),
            $service->icon(),
            $status->label(),
            $action,
            TunnelServiceReader::opensWith($chats, $status, $chosen),
            TunnelServiceReader::cautionOf($service),
        );
    }
}
