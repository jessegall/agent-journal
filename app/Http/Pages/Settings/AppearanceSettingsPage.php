<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings;

use App\Engine\Data\PageComponentData;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Settings\Enums\SettingGroup;
use App\Http\Layouts\Settings\SettingGroupPageLayout;
use App\Http\Requests\SettingAppearanceRequest;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Override;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The Appearance section of the settings: light or dark, and how code looks, with an example of the chosen theme.
 */
#[TypeScript]
#[PageRequest(SettingAppearanceRequest::class)]
#[Route('/settings/appearance', 'settings.appearance', ['auth'])]
final class AppearanceSettingsPage extends SettingGroupPageLayout
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function openSection(): SettingGroupData
    {
        return $this->sectionOf(SettingGroup::Appearance);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function sectionContent(): Option
    {
        return Some::create(PageComponentData::ofPage(self::class, 'pages/settings/partials/ThemeChoice'));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function sectionFooter(): Option
    {
        return Some::create(PageComponentData::ofPage(self::class, 'pages/settings/partials/CodeThemeExample'));
    }
}
