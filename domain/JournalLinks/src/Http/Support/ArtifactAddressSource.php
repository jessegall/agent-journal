<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Http\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sharing\Dto\LinkAddress;
use App\Engine\Sharing\Enums\LinkDoor;
use App\Http\Data\PageActionData;
use App\Http\Data\ShareAddressData;
use App\Http\Data\ShareTunnelData;
use App\Http\Dialogs\Contracts\ShareAddressSource;
use App\Http\Support\OwnerCheck;
use Domain\JournalLinks\Contracts\Tunnel;
use Domain\JournalLinks\Dto\AddressUsage;
use Domain\JournalLinks\Dto\StandingAddress;
use Domain\JournalLinks\Enums\TunnelServiceStatus;
use Domain\JournalLinks\Http\Settings\TunnelsSection;
use Domain\JournalLinks\Models\JournalTunnel;
use Domain\JournalLinks\Support\InviteAddress;
use Domain\JournalLinks\Support\PublicAddress;
use Domain\JournalLinks\Support\StandingAddressReader;
use Domain\JournalLinks\Tunnels\TunnelFinder;
use Override;

/**
 * The public address of the journal: its own name when that is public, else the tunnel that serves now.
 */
final readonly class ArtifactAddressSource implements ShareAddressSource
{
    public function __construct(
        private InviteAddress $address,
        private TunnelFinder $services,
        private TunnelServiceReader $offers,
        private AddressedChatReader $chats,
        private OwnerCheck $owner,
        private PublicAddress $own,
        private StandingAddressReader $standing,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function read(): ShareAddressData
    {
        if ($this->address->isPublic()) {
            return ShareAddressData::from([
                'address' => $this->address->written(),
                'tunnels' => [],
                'restriction' => new None(),
            ]);
        }

        if (! $this->owner->passes()) {
            return ShareAddressData::from([
                'address' => new None(),
                'tunnels' => [],
                'restriction' => __('journal-links.tunnels.ask_owner'),
            ]);
        }

        return ShareAddressData::from([
            'address' => new None(),
            'tunnels' => $this->tunnels(),
            'restriction' => new None(),
            'setUpHref' => route(TunnelsSection::ROUTE),
        ]);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function standing(): Option
    {
        return $this->standing->read()->map($this->linkAddressOf(...));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function hosts(): array
    {
        $hosts = [...$this->own->host()];

        foreach (JournalTunnel::byProvider() as $tunnel) {
            array_push($hosts, ...$tunnel->printed_address->flatMap(PublicAddress::hostOf(...)));
        }

        return $hosts;
    }

    /**
     * The same address, as public links take it.
     */
    private function linkAddressOf(StandingAddress $address): LinkAddress
    {
        $door = $address->isTunnel ? LinkDoor::Tunnel : LinkDoor::Direct;

        return new LinkAddress("https://{$address->host}", $door, $address->seenAt);
    }

    /**
     * The services somebody signed in to and those that are off; a single one to set up while there is neither.
     *
     * @return list<ShareTunnelData>
     */
    private function tunnels(): array
    {
        $tunnels = JournalTunnel::byProvider();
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
     * @return ShareTunnelData
     */
    private function tunnelOf(
        Tunnel $service,
        TunnelServiceStatus $status,
        AddressUsage $chats,
        Option $tunnel = new None(),
        Option $chosen = new None(),
    ): ShareTunnelData {
        $action = $this->offers->offer($service, $chats, $tunnel, $chosen);
        $settings = route(TunnelsSection::ROUTE);

        if ($status->is(TunnelServiceStatus::NeedsUser)) {
            $action = new Some(PageActionData::visit(__('journal-links.tunnels.sign_in_again'), $settings));
        }

        return ShareTunnelData::from([
            'key' => $service->key(),
            'name' => $service->name(),
            'icon' => $service->icon(),
            'state' => $status->label(),
            'action' => $action,
            'opens' => TunnelServiceReader::opensWith($chats, $status, $chosen),
            'caution' => TunnelServiceReader::cautionOf($service),
        ]);
    }
}
