<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Settings\Enums\SettingGroup;
use App\Http\Attributes\DataResolver;
use App\Http\Data\PageComponentData;
use App\Http\Data\ResourcesData;
use App\Http\Layouts\Settings\SettingGroupPageLayout;
use App\Http\Screens\Attributes\Route;
use Override;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The Resources section of the settings: how much of the computer the journal, its agents and their commands may use.
 */
#[TypeScript]
#[Route('/settings/resources', 'settings.resources', ['auth'])]
final class ResourcesSettingsPage extends SettingGroupPageLayout
{
    #[DataResolver(ResourcesDataResolver::class)]
    public ClosureLazy|Option|ResourcesData $resources;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function openSection(): SettingGroupData
    {
        return $this->sectionOf(SettingGroup::Resources);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function openHref(): string
    {
        return route('settings.resources');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function sectionContent(): Option
    {
        return Some::create(PageComponentData::ofPage(self::class, 'pages/settings/partials/Resources'));
    }
}
