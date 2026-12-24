<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Http\Settings;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Actors\JournalOwners;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Data\PageComponentData;
use App\Http\Pages\Contracts\DomainSettingsBlock;
use Domain\JournalLinks\Data\AddressSettingsData;
use Domain\JournalLinks\Data\TunnelAccessData;
use Domain\JournalLinks\Data\TunnelChoiceData;
use Domain\JournalLinks\Enums\AddressState;
use Domain\JournalLinks\Enums\TunnelProvider;
use Domain\JournalLinks\Events\JournalTunnelEvent;
use Domain\JournalLinks\Models\JournalTunnel;
use Domain\JournalLinks\Support\PublicAddress;
use Domain\JournalLinks\Support\SavedTunnelKeyReader;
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
        private SavedTunnelKeyReader $savedKeys,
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

        return new Some($chosen->map($this->throughTunnel(...))->getOrCall($this->ownAddress(...)));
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
    private function ownAddress(): AddressSettingsData
    {
        return new AddressSettingsData(
            address: $this->address->written(),
            state: $this->address->isPublic() ? AddressState::Public : AddressState::NotPublic,
            changedAt: new None(),
            mayChange: false,
            chosen: TunnelChoiceData::OFF,
            choices: self::choices(),
            access: new None(),
        );
    }

    /**
     * The journal at the address of its tunnel, or its own while the tunnel has none.
     */
    private function throughTunnel(JournalTunnel $tunnel): AddressSettingsData
    {
        $picker = $this->savedKeys->picker();
        $state = AddressState::ofTunnel($tunnel);

        return new AddressSettingsData(
            address: $tunnel->address->filter(static fn (): bool => $state->hasAddress())->getOrCall($this->address->written(...)),
            state: $state,
            changedAt: $tunnel->changed_at,
            mayChange: $tunnel->mayChangeAddress(),
            chosen: $tunnel->provider->value,
            choices: self::choices(),
            access: new Some(TunnelAccessData::ofTunnel($tunnel, $picker)),
        );
    }

    /**
     * Everything the tunnel can be.
     *
     * @return list<TunnelChoiceData>
     */
    private static function choices(): array
    {
        return [TunnelChoiceData::off(), ...array_map(TunnelChoiceData::through(...), TunnelProvider::cases())];
    }
}
