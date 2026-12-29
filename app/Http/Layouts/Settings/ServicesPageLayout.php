<?php

declare(strict_types=1);

namespace App\Http\Layouts\Settings;

use App\Engine\Data\PageComponentData;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Settings\Enums\SettingGroup;
use App\Http\Attributes\DataResolver;
use App\Http\Data\AgentServicesData;
use App\Http\Data\ServicesData;
use App\Http\Pages\Settings\AgentServicesResolver;
use App\Http\Pages\Settings\ServicesDataResolver;
use App\Http\Pages\Settings\ServicesSettingsPage;
use App\Http\Pages\Settings\SettingGroupData;
use App\Http\Screens\Attributes\ParentPage;
use Inertia\DeferProp;
use Override;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;

/**
 * The page object of the Services section of the settings: the journal's own services as the updater reports them and
 * the containers of the agent daemon, with the log of one container in the panel beside them.
 */
#[ParentPage(ServicesSettingsPage::class)]
abstract class ServicesPageLayout extends SettingGroupPageLayout
{
    #[DataResolver(ServicesDataResolver::class)]
    public ClosureLazy|ServicesData $services;

    /**
     * Read after the page shows, as it asks the agent daemon.
     */
    #[DataResolver(AgentServicesResolver::class, group: 'agents')]
    public DeferProp|AgentServicesData $agentServices;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function openSection(): SettingGroupData
    {
        return $this->sectionOf(SettingGroup::Services);
    }

    /**
     * The address of the services alone, whose link the sidebar marks and where the panel closes to.
     */
    #[Override]
    final protected function openHref(): string
    {
        return route('settings.services');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function sectionContent(): Option
    {
        return Some::create(PageComponentData::ofPage(ServicesSettingsPage::class, 'pages/settings/partials/Services'));
    }
}
