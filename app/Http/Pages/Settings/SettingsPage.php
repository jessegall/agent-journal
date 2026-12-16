<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings;

use App\Engine\Settings\Enums\SettingGroup;
use App\Engine\Setups\Events\SetupRunEvent;
use App\Http\Attributes\DataResolver;
use App\Http\Data\PageComponentData;
use App\Http\Data\SetupsData;
use App\Http\Data\VersionData;
use App\Http\Layouts\Settings\SettingGroupPageLayout;
use App\Http\Screens\Attributes\Route;
use Inertia\LiveProp;
use Override;
use PhpOption\Option;
use PhpOption\Some;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The settings as they open, on the System section: the version that runs, the newest one of its branch and Update now,
 * the setups the journal offers, and the settings of how the journal updates.
 */
#[TypeScript]
#[Route('/settings', 'settings', ['auth'])]
final class SettingsPage extends SettingGroupPageLayout
{
    /**
     * The version of the journal, from the status the host updater last wrote.
     */
    #[DataResolver(VersionDataResolver::class)]
    public ClosureLazy|VersionData $version;

    /**
     * Every setup with how far the viewer came, read again whenever one changes.
     */
    #[DataResolver(SetupsDataResolver::class, invalidatedBy: [SetupRunEvent::class])]
    public LiveProp|SetupsData $setups;

    #[Override]
    public static function section(): SettingGroup
    {
        return SettingGroup::System;
    }

    #[Override]
    protected function sectionContent(): Option
    {
        return Some::create(PageComponentData::ofPage(self::class, 'pages/settings/partials/SystemSummary'));
    }
}
