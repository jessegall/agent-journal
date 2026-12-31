<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings;

use App\Engine\Data\PageComponentData;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Settings\Enums\SettingGroup;
use App\Engine\Setups\Events\SetupRunEvent;
use App\Engine\Updates\Events\UpdateEvent;
use App\Http\Attributes\DataResolver;
use App\Http\Attributes\Dialog;
use App\Http\Data\SetupsData;
use App\Http\Data\VersionData;
use App\Http\Dialogs\UpdateLogDialog;
use App\Http\Layouts\Settings\SettingGroupPageLayout;
use App\Http\Requests\SettingsPageRequest;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Inertia\LiveProp;
use Override;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The settings as they open, on the System section: the version that runs, the newest one of its branch, Update now and
 * the last update's log, the setups the journal offers, and the settings of how the journal updates.
 */
#[TypeScript]
#[Dialog(UpdateLogDialog::class)]
#[Route('/settings', 'settings', ['auth'])]
#[PageRequest(SettingsPageRequest::class)]
final class SettingsPage extends SettingGroupPageLayout
{
    /**
     * The version of the journal, from the status the host updater last wrote, read again whenever it reports a change.
     */
    #[DataResolver(VersionDataResolver::class, reloadSignals: [UpdateEvent::class])]
    public LiveProp|VersionData $version;

    /**
     * Every setup with how far the viewer came, read again whenever one changes.
     */
    #[DataResolver(SetupsDataResolver::class, reloadSignals: [SetupRunEvent::class])]
    public LiveProp|SetupsData $setups;

    /**
     * The actions at the end of the page that cannot be undone: Reset all settings, Factory reset and Uninstall journal,
     * read again whenever the updater reports a change.
     */
    #[DataResolver(DangerSectionDataResolver::class, reloadSignals: [UpdateEvent::class])]
    public LiveProp|DangerSectionData $danger;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function openSection(): SettingGroupData
    {
        return $this->sectionOf(SettingGroup::System)->withSettingsLabel();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function sectionContent(): Option
    {
        return Some::create(PageComponentData::ofPage(self::class, 'pages/settings/partials/SystemSummary'));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function sectionFooter(): Option
    {
        return Some::create(PageComponentData::ofPage(self::class, 'pages/settings/partials/SystemDanger'));
    }
}
