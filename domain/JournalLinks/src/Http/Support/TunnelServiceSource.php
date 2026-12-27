<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Http\Support;

use App\Engine\Data\PageComponentData;
use App\Engine\Options\Option;
use App\Engine\Updates\Events\UpdateEvent;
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

        return array_map(
            static fn (Tunnel $service): ListedIntegration => self::listed(
                $service,
                TunnelServiceStatus::of(Option::fromValue($tunnels->get($service->key()))),
            ),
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
     * The service with how it is now.
     */
    private static function listed(Tunnel $service, TunnelServiceStatus $status): ListedIntegration
    {
        $line = implode(' · ', [__('journal-links.service.role'), $status->label()]);
        $needsUser = $status->is(TunnelServiceStatus::NeedsUser);

        return new ListedIntegration($service->key(), $service->name(), $line, $service->icon(), $needsUser);
    }
}
