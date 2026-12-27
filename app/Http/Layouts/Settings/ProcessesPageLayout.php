<?php

declare(strict_types=1);

namespace App\Http\Layouts\Settings;

use App\Engine\Data\PageComponentData;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Settings\Enums\SettingGroup;
use App\Engine\Shell\Events\ProcessLineEvent;
use App\Http\Attributes\DataResolver;
use App\Http\Data\ProcessListData;
use App\Http\Pages\Settings\ProcessesSettingsPage;
use App\Http\Pages\Settings\ProcessListDataResolver;
use App\Http\Pages\Settings\SettingGroupData;
use App\Http\Screens\Attributes\ParentPage;
use Inertia\LiveProp;
use Override;

/**
 * The page object of the Processes section of the settings: the processes of every agent, with the output of one in the
 * panel beside them.
 */
#[ParentPage(ProcessesSettingsPage::class)]
abstract class ProcessesPageLayout extends SettingGroupPageLayout
{
    /**
     * What runs, waits and ended lately, read again as any of it changes.
     */
    #[DataResolver(ProcessListDataResolver::class, reloadSignals: [ProcessLineEvent::class])]
    public LiveProp|ProcessListData $processes;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function openSection(): SettingGroupData
    {
        return $this->sectionOf(SettingGroup::Processes);
    }

    /**
     * The address of the processes alone, whose link the sidebar marks and where the panel closes to.
     */
    #[Override]
    final protected function openHref(): string
    {
        return route('settings.processes');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function sectionContent(): Option
    {
        return Some::create(PageComponentData::ofPage(ProcessesSettingsPage::class, 'components/list/ProcessList'));
    }
}
