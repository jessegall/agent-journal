<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Http\Support;

use App\Engine\Data\PageComponentData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Updates\Events\UpdateEvent;
use App\Http\Data\PageActionData;
use App\Http\Dto\ListedIntegration;
use App\Http\Pages\Contracts\ListedServiceSource;
use App\Http\Support\OwnerCheck;
use Domain\JournalLinks\Contracts\Tunnel;
use Domain\JournalLinks\Data\TunnelIntegrationData;
use Domain\JournalLinks\Enums\TunnelServiceStatus;
use Domain\JournalLinks\Events\JournalInviteEvent;
use Domain\JournalLinks\Events\JournalLinkEvent;
use Domain\JournalLinks\Events\JournalTunnelEvent;
use Domain\JournalLinks\Models\JournalTunnel;
use Domain\JournalLinks\Tunnels\TunnelFinder;
use Override;

/**
 * The services of tunnels among the integrations, for the owners of the journal.
 */
final readonly class TunnelServiceSource implements ListedServiceSource
{
    public function __construct(
        private TunnelFinder $services,
        private TunnelIntegrationReader $integrations,
        private OwnerCheck $owner,
        private TunnelServiceReader $offers,
        private AddressedChatReader $chats,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function services(): array
    {
        if (! $this->owner->passes()) {
            return [];
        }

        $tunnels = JournalTunnel::query()->get()->toBase()->keyBy('provider');

        $chosen = Option::fromValue($tunnels->firstWhere('is_chosen', true));
        $chats = $this->chats->read();

        return array_map(
            function (Tunnel $service) use ($tunnels, $chosen, $chats): ListedIntegration {
                $tunnel = Option::fromValue($tunnels->get($service->key()));
                $use = $this->offers->offer($service, $chats, $tunnel, $chosen);

                $status = TunnelServiceStatus::of($tunnel);
                $opens = $use->isDefined() ? TunnelServiceReader::opensWith($chats, $status, $chosen) : new None();
                $notes = [...$opens, ...($use->isDefined() ? TunnelServiceReader::cautionOf($service) : new None())];

                return self::listed($service, $status, $notes, $use);
            },
            $this->services->all(),
        );
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function has(string $key): bool
    {
        return $this->owner->passes() && $this->services->find($key)->isDefined();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function component(): PageComponentData
    {
        return PageComponentData::ofPage(self::class, 'components/tunnels/TunnelIntegration');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function contentOf(string $key): TunnelIntegrationData
    {
        return $this->integrations->read($this->services->get($key));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function reloadSignals(): array
    {
        return [JournalTunnelEvent::class, JournalLinkEvent::class, JournalInviteEvent::class, UpdateEvent::class];
    }

    /**
     * The service with how it is now, and the button that has the journal use it.
     *
     * @param  Tunnel  $service
     * @param  TunnelServiceStatus  $status
     * @param  list<string>  $notes  what to know before pressing it
     * @param  Option<PageActionData>  $use
     * @return ListedIntegration
     */
    private static function listed(
        Tunnel $service,
        TunnelServiceStatus $status,
        array $notes = [],
        Option $use = new None(),
    ): ListedIntegration {
        $line = implode(' · ', [__('journal-links.service.role'), $status->label(), ...$notes]);

        return new ListedIntegration(
            $service->key(),
            $service->name(),
            $line,
            $service->icon(),
            $status->is(TunnelServiceStatus::NeedsUser),
            $use,
        );
    }
}
