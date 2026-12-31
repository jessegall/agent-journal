<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Http\Pages;

use App\Engine\Data\PageComponentData;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Settings\Data\SettingData;
use App\Engine\Updates\Events\UpdateEvent;
use App\Http\Attributes\DataResolver;
use App\Http\Layouts\Settings\SettingsPageLayout;
use App\Http\Middleware\OwnerGuard;
use App\Http\Pages\Settings\SettingGroupData;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\JournalLinks\Data\TunnelsData;
use Domain\JournalLinks\Events\JournalInviteEvent;
use Domain\JournalLinks\Events\JournalLinkEvent;
use Domain\JournalLinks\Events\JournalTunnelEvent;
use Domain\JournalLinks\Http\Requests\TunnelsRequest;
use Domain\JournalLinks\Http\Resolvers\TunnelsDataResolver;
use Domain\JournalLinks\Http\Settings\TunnelsSection;
use Domain\JournalLinks\JournalLinksDomain;
use Domain\JournalLinks\Support\MachineTunnel;
use Inertia\LiveProp;
use Override;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The Tunnels section of the settings: the address other journals reach this one at, the services that can give it one,
 * and what uses it.
 */
#[TypeScript]
#[PageRequest(TunnelsRequest::class)]
#[Route('/settings/tunnels', TunnelsSection::ROUTE, ['auth', OwnerGuard::class])]
final class TunnelsPage extends SettingsPageLayout
{
    /**
     * The address with its services and its uses, read again as any of them changes.
     */
    #[DataResolver(TunnelsDataResolver::class, reloadSignals: [
        JournalTunnelEvent::class,
        JournalInviteEvent::class,
        JournalLinkEvent::class,
        UpdateEvent::class,
    ])]
    public LiveProp|TunnelsData $tunnels;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function openSection(): SettingGroupData
    {
        return SettingGroupData::from([
            'key' => 'tunnels',
            'title' => __('journal-links.tunnels.title'),
            'line' => __('journal-links.tunnels.line'),
            'settings' => $this->machineSettings(),
        ])->withSettingsLabel();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function openHref(): string
    {
        return route(TunnelsSection::ROUTE);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function sectionContent(): Option
    {
        return new Some(PageComponentData::ofPage(self::class, 'components/tunnels/Tunnels'));
    }

    /**
     * The controls for calls from connected machines.
     *
     * @return list<SettingData>
     */
    private function machineSettings(): array
    {
        $settings = $this->settings->ofDomain(new JournalLinksDomain());

        return array_values(array_filter($settings, self::isMachineSetting(...)));
    }

    /**
     * Whether the setting allows machines to reach this tunnel.
     */
    private static function isMachineSetting(SettingData $setting): bool
    {
        return $setting->key === MachineTunnel::SETTING;
    }
}
