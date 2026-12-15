<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings;

use App\Engine\Settings\Enums\SettingGroup;
use App\Http\Layouts\Settings\SettingsPageLayout;
use App\Http\Screens\Attributes\Route;
use Override;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The Memory section of the settings: what agents keep from one session to the next.
 */
#[TypeScript]
#[Route('/settings/memory', 'settings.memory', ['auth'])]
final class MemorySettingsPage extends SettingsPageLayout
{
    #[Override]
    public static function section(): SettingGroup
    {
        return SettingGroup::Memory;
    }
}
