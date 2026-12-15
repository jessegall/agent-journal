<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings;

use App\Engine\Settings\Enums\SettingGroup;
use App\Http\Layouts\Settings\SettingsPageLayout;
use App\Http\Screens\Attributes\Route;
use Override;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The Storage section of the settings: how long files no project uses are kept.
 */
#[TypeScript]
#[Route('/settings/storage', 'settings.storage', ['auth'])]
final class StorageSettingsPage extends SettingsPageLayout
{
    #[Override]
    public static function section(): SettingGroup
    {
        return SettingGroup::Storage;
    }
}
