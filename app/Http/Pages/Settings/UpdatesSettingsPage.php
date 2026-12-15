<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings;

use App\Engine\Settings\Enums\SettingGroup;
use App\Http\Attributes\DataResolver;
use App\Http\Data\PageComponentData;
use App\Http\Data\VersionData;
use App\Http\Layouts\Settings\SettingGroupPageLayout;
use App\Http\Screens\Attributes\Route;
use Override;
use PhpOption\Option;
use PhpOption\Some;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The Updates section of the settings: the version that runs, the newest one of its branch and Update now, above the
 * settings of how the journal updates.
 */
#[TypeScript]
#[Route('/settings/updates', 'settings.updates', ['auth'])]
final class UpdatesSettingsPage extends SettingGroupPageLayout
{
    /**
     * @var ClosureLazy|VersionData
     */
    #[DataResolver(VersionDataResolver::class)]
    public ClosureLazy|VersionData $version;

    #[Override]
    public static function section(): SettingGroup
    {
        return SettingGroup::Updates;
    }

    #[Override]
    protected function sectionContent(): Option
    {
        return Some::create(PageComponentData::ofPage(self::class, 'pages/settings/partials/VersionSummary'));
    }
}
