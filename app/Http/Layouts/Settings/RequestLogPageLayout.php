<?php

declare(strict_types=1);

namespace App\Http\Layouts\Settings;

use App\Engine\Data\PageComponentData;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Settings\Enums\SettingGroup;
use App\Http\Attributes\DataResolver;
use App\Http\Data\RequestLogData;
use App\Http\Pages\Settings\RequestLogDataResolver;
use App\Http\Pages\Settings\RequestLogSettingsPage;
use App\Http\Pages\Settings\SettingGroupData;
use App\Http\Screens\Attributes\ParentPage;
use Override;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;

/**
 * The page object of the Request log section of the settings: the newest requests the journal served, with the
 * details of one of them in the panel beside them.
 */
#[ParentPage(RequestLogSettingsPage::class)]
abstract class RequestLogPageLayout extends SettingGroupPageLayout
{
    #[DataResolver(RequestLogDataResolver::class)]
    public ClosureLazy|RequestLogData $requestLog;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function openSection(): SettingGroupData
    {
        return $this->sectionOf(SettingGroup::RequestLog);
    }

    /**
     * The address of the request log alone, whose link the sidebar marks and where the panel closes to.
     */
    #[Override]
    final protected function openHref(): string
    {
        return route('settings.request-log');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function sectionContent(): Option
    {
        return Some::create(
            PageComponentData::ofPage(RequestLogSettingsPage::class, 'pages/settings/partials/RequestLog'),
        );
    }
}
