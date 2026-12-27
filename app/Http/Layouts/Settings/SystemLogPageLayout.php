<?php

declare(strict_types=1);

namespace App\Http\Layouts\Settings;

use App\Engine\Data\PageComponentData;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Settings\Enums\SettingGroup;
use App\Engine\SystemLog\Events\SystemLogEvent;
use App\Http\Attributes\DataResolver;
use App\Http\Data\SystemLogData;
use App\Http\Pages\Settings\SettingGroupData;
use App\Http\Pages\Settings\SystemLogDataResolver;
use App\Http\Pages\Settings\SystemLogSettingsPage;
use App\Http\Screens\Attributes\ParentPage;
use Inertia\LiveProp;
use Override;

/**
 * The page object of the System log section of the settings: what the journal logged, with the details of one entry in
 * the panel beside them.
 */
#[ParentPage(SystemLogSettingsPage::class)]
abstract class SystemLogPageLayout extends SettingGroupPageLayout
{
    /**
     * The newest entries, read again when something is logged.
     */
    #[DataResolver(SystemLogDataResolver::class, reloadSignals: [SystemLogEvent::class])]
    public LiveProp|SystemLogData $systemLog;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function openSection(): SettingGroupData
    {
        return $this->sectionOf(SettingGroup::SystemLog);
    }

    /**
     * The address of the system log alone, whose link the sidebar marks and where the panel closes to.
     */
    #[Override]
    final protected function openHref(): string
    {
        return route('settings.system-log');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function sectionContent(): Option
    {
        return Some::create(
            PageComponentData::ofPage(SystemLogSettingsPage::class, 'pages/settings/partials/SystemLog'),
        );
    }
}
