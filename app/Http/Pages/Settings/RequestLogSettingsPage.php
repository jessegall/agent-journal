<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings;

use App\Engine\Settings\Enums\SettingGroup;
use App\Http\Attributes\DataResolver;
use App\Http\Data\PageComponentData;
use App\Http\Data\RequestLogData;
use App\Http\Layouts\Settings\SettingGroupPageLayout;
use App\Http\Screens\Attributes\Route;
use Override;
use PhpOption\Option;
use PhpOption\Some;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The Request log section of the settings: the newest requests the journal served.
 */
#[TypeScript]
#[Route('/settings/request-log', 'settings.request-log', ['auth'])]
final class RequestLogSettingsPage extends SettingGroupPageLayout
{
    #[DataResolver(RequestLogDataResolver::class)]
    public ClosureLazy|RequestLogData $requestLog;

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function section(): SettingGroup
    {
        return SettingGroup::RequestLog;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function sectionContent(): Option
    {
        return Some::create(PageComponentData::ofPage(self::class, 'pages/settings/partials/RequestLog'));
    }
}
