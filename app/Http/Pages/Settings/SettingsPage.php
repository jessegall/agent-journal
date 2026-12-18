<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Settings\Enums\SettingGroup;
use App\Engine\Setups\Events\SetupRunEvent;
use App\Engine\Updates\Events\UpdateEvent;
use App\Http\Attributes\DataResolver;
use App\Http\Data\PageComponentData;
use App\Http\Data\SetupsData;
use App\Http\Data\VersionData;
use App\Http\Layouts\Settings\SettingGroupPageLayout;
use App\Http\Screens\Attributes\Route;
use Inertia\LiveProp;
use Inertia\OptionalProp;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The settings as they open, on the System section: the version that runs, the newest one of its branch, Update now and
 * the last update's log, the setups the journal offers, and the settings of how the journal updates.
 */
#[TypeScript]
#[Route('/settings', 'settings', ['auth'])]
final class SettingsPage extends SettingGroupPageLayout
{
    /**
     * The version of the journal, from the status the host updater last wrote, read again whenever it reports a change.
     */
    #[DataResolver(VersionDataResolver::class, reloadSignals: [UpdateEvent::class])]
    public LiveProp|VersionData $version;

    /**
     * What the last update printed, read only when its dialog opens; none when the updater kept no log.
     *
     * @var OptionalProp|Option<string>
     */
    #[DataResolver(UpdateLogResolver::class)]
    public OptionalProp|Option $updateLog;

    /**
     * Every setup with how far the viewer came, read again whenever one changes.
     */
    #[DataResolver(SetupsDataResolver::class, reloadSignals: [SetupRunEvent::class])]
    public LiveProp|SetupsData $setups;

    /**
     * The actions at the end of the page that cannot be undone: Reset all settings and Factory reset.
     */
    #[Computed]
    public ClosureLazy|DangerSectionData $danger {
        get => Lazy::closure($this->dangerOf(...));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function section(): SettingGroup
    {
        return SettingGroup::System;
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

    /**
     * The Danger section for the journal's settings as they are now.
     */
    private function dangerOf(): DangerSectionData
    {
        return DangerSectionData::ofSettings($this->settings->all());
    }
}
