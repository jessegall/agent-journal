<?php

declare(strict_types=1);

namespace App\Http\Layouts\Settings;

use App\Engine\Options\Some;
use App\Engine\Settings\Enums\SettingGroup;
use App\Http\Data\PageLinkData;
use App\Http\Pages\Settings\SettingGroupData;
use Override;

/**
 * The page object of the Extensions section of the settings: the list, the look at a version and one extension.
 */
abstract class ExtensionsPageLayout extends SettingGroupPageLayout
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function openSection(): SettingGroupData
    {
        return $this->sectionOf(SettingGroup::Extensions);
    }

    /**
     * The way back to the list, for the pages below it.
     *
     * @return Some<PageLinkData>
     */
    final protected function backToList(): Some
    {
        $label = __('core.engine.settings.group.extensions.label');

        return new Some(PageLinkData::of($label, $this->openHref(), false));
    }

    /**
     * The address of the list, whose link the sidebar marks.
     */
    #[Override]
    final protected function openHref(): string
    {
        return route('settings.extensions');
    }
}
