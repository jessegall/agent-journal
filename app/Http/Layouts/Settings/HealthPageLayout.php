<?php

declare(strict_types=1);

namespace App\Http\Layouts\Settings;

use App\Engine\Data\PageComponentData;
use App\Engine\Health\Events\HealthEvent;
use App\Engine\Health\Events\HealthMeasureEvent;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Settings\Enums\SettingGroup;
use App\Http\Attributes\DataResolver;
use App\Http\Attributes\DiffersPerPage;
use App\Http\Data\Health\AgentActivityData;
use App\Http\Data\Health\HealthData;
use App\Http\Pages\Settings\HealthActivityResolver;
use App\Http\Pages\Settings\HealthDataResolver;
use App\Http\Pages\Settings\HealthSettingsPage;
use App\Http\Pages\Settings\SettingGroupData;
use App\Http\Screens\Attributes\ParentPage;
use Inertia\LiveProp;
use Inertia\ScrollProp;
use Override;

/**
 * The page object of the Health section of the settings: what the journal measures of itself, with one measure in the
 * panel beside it.
 */
#[ParentPage(HealthSettingsPage::class)]
abstract class HealthPageLayout extends SettingGroupPageLayout
{
    /**
     * The measures by group, with a mark on the open one, which is why each page reads them anew.
     */
    #[DiffersPerPage]
    #[DataResolver(HealthDataResolver::class, reloadSignals: [HealthMeasureEvent::class, HealthEvent::class])]
    public LiveProp|HealthData $healthMeasures;

    /**
     * What each agent does on the machines of the viewer.
     *
     * @phpstan-var ScrollProp<AgentActivityData>|AgentActivityData
     */
    #[DataResolver(HealthActivityResolver::class)]
    public ScrollProp|AgentActivityData $agentActivity;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function openSection(): SettingGroupData
    {
        return $this->sectionOf(SettingGroup::Health);
    }

    /**
     * The address of the section alone, whose link the sidebar marks and where the panel closes to.
     */
    #[Override]
    final protected function openHref(): string
    {
        return route('settings.health');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function sectionContent(): Option
    {
        return Some::create(PageComponentData::ofPage(HealthSettingsPage::class, 'pages/settings/partials/Health'));
    }
}
