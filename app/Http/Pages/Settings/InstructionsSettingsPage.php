<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings;

use App\Engine\Settings\Enums\SettingGroup;
use App\Http\Layouts\Settings\SettingGroupPageLayout;
use App\Http\Screens\Attributes\Route;
use Override;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The Instructions section of the settings: how new instructions and skills reach the agents.
 */
#[TypeScript]
#[Route('/settings/instructions', 'settings.instructions', ['auth'])]
final class InstructionsSettingsPage extends SettingGroupPageLayout
{
    #[Override]
    public static function section(): SettingGroup
    {
        return SettingGroup::Instructions;
    }
}
