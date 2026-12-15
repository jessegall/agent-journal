<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings;

use App\Engine\Settings\Enums\SettingGroup;
use App\Http\Layouts\Settings\SettingsPageLayout;
use App\Http\Screens\Attributes\Route;
use Override;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The Skills section of the settings: how agents read their skills.
 */
#[TypeScript]
#[Route('/settings/skills', 'settings.skills', ['auth'])]
final class SkillsSettingsPage extends SettingsPageLayout
{
    #[Override]
    public static function section(): SettingGroup
    {
        return SettingGroup::Skills;
    }
}
