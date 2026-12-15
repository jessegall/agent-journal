<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings;

use App\Engine\Settings\Enums\SettingGroup;
use App\Http\Layouts\Settings\SettingGroupPageLayout;
use App\Http\Screens\Attributes\Route;
use Override;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The settings as they open: the Agents section, without a panel open beside it.
 */
#[TypeScript]
#[Route('/settings', 'settings', ['auth'])]
final class SettingsPage extends SettingGroupPageLayout
{
    #[Override]
    public static function section(): SettingGroup
    {
        return SettingGroup::Agents;
    }
}
