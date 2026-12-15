<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings;

use App\Engine\Settings\Enums\SettingGroup;
use App\Http\Attributes\DataResolver;
use App\Http\Data\PageComponentData;
use App\Http\Data\ServiceLogData;
use App\Http\Data\ServicesData;
use App\Http\Layouts\Settings\SettingGroupPageLayout;
use App\Http\Screens\Attributes\Route;
use Inertia\OptionalProp;
use Override;
use PhpOption\Option;
use PhpOption\Some;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The Services section of the settings: the journal's own services as the updater reports them, and the containers of
 * the agent daemon, each with its log.
 */
#[TypeScript]
#[Route('/settings/services', 'settings.services', ['auth'])]
final class ServicesSettingsPage extends SettingGroupPageLayout
{
    #[DataResolver(ServicesDataResolver::class)]
    public ClosureLazy|ServicesData $services;

    /**
     * The log of the container a reload names, read only when one is opened.
     */
    #[DataResolver(ServiceLogResolver::class)]
    public OptionalProp|ServiceLogData $serviceLog;

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function section(): SettingGroup
    {
        return SettingGroup::Services;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function sectionContent(): Option
    {
        return Some::create(PageComponentData::ofPage(self::class, 'pages/settings/partials/Services'));
    }
}
