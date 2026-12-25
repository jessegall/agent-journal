<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Http\Settings;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Actors\JournalOwners;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\SignIns\SavedKeyReader;
use App\Http\Data\PageComponentData;
use App\Http\Pages\Contracts\DomainSettingsBlock;
use Domain\JournalLinks\Contracts\Tunnel;
use Domain\JournalLinks\Data\AddressSettingsData;
use Domain\JournalLinks\Data\TunnelChoiceData;
use Domain\JournalLinks\Data\TunnelSignInData;
use Domain\JournalLinks\Enums\AddressStatus;
use Domain\JournalLinks\Events\JournalTunnelEvent;
use Domain\JournalLinks\Models\JournalTunnel;
use Domain\JournalLinks\Support\PublicAddress;
use Domain\JournalLinks\Tunnels\TunnelFinder;
use Override;

/**
 * Where other journals reach this one, with its tunnel, for the owners of the journal.
 */
final readonly class AddressSettingsBlock implements DomainSettingsBlock
{
    public function __construct(
        private CurrentActor $current,
        private JournalOwners $owners,
        private PublicAddress $address,
        private SavedKeyReader $savedKeys,
        private TunnelFinder $services,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function component(): PageComponentData
    {
        return PageComponentData::ofPage(self::class, 'components/settings/AddressSettings');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function content(): Option
    {
        if (! $this->owners->includes($this->current->actor())) {
            return new None();
        }

        $chosen = JournalTunnel::query()->chosen()->option();

        return new Some($chosen->map($this->throughTunnel(...))->getOrCall($this->publicAddress(...)));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function reloadSignals(): array
    {
        return [JournalTunnelEvent::class];
    }

    /**
     * The journal at its own address.
     */
    private function publicAddress(): AddressSettingsData
    {
        return AddressSettingsData::from([
            'address' => $this->address->written(),
            'state' => AddressStatus::ofPublicAddress($this->address),
            'chosen' => TunnelChoiceData::OFF,
            'choices' => TunnelChoiceData::choicesOf($this->services->all()),
        ]);
    }

    /**
     * The journal at the address of its tunnel, or its own while the tunnel has none.
     */
    private function throughTunnel(JournalTunnel $tunnel): AddressSettingsData
    {
        $status = AddressStatus::ofTunnel($tunnel);
        $address = $tunnel->address->filter(static fn (): bool => $status->hasAddress());
        $picker = $this->savedKeys->picker();

        $signIn = $this->services->find($tunnel->provider)
            ->map(static fn (Tunnel $service): TunnelSignInData => TunnelSignInData::to($service, $tunnel, $picker));

        return AddressSettingsData::from([
            'address' => $address->getOrCall($this->address->written(...)),
            'state' => $status,
            'changedAt' => $tunnel->changed_at,
            'isTemporary' => $tunnel->isAddressTemporary(),
            'chosen' => $tunnel->provider,
            'choices' => TunnelChoiceData::choicesOf($this->services->all()),
            'signIn' => $signIn,
        ]);
    }
}
