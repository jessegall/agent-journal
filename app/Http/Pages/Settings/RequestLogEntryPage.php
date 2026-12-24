<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Enums\Icon;
use App\Http\Attributes\DataResolver;
use App\Http\Data\RequestLogEntryPanelData;
use App\Http\Layouts\Settings\RequestLogPageLayout;
use App\Http\Requests\RequestLogEntryRequest;
use App\Http\Requests\SettingRequestLogShowRequest;
use App\Http\Screens\Attributes\ChildAddress;
use App\Http\Screens\Attributes\ChildScreen;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\PanelComponent;
use App\Http\Screens\Data\ChildScreenTabData;
use Override;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The request log with the details of one request in the panel beside it.
 */
#[TypeScript]
#[ChildAddress('{entry}', 'settings.request-log.show')]
#[PanelComponent('pages/settings/partials/RequestLogEntryPanel')]
#[ChildScreen(
    'request',
    'settings.request-log.show',
    'core.pages.settings.request_log.entry_label',
    Icon::Activity,
    10,
)]
#[PageRequest(SettingRequestLogShowRequest::class)]
final class RequestLogEntryPage extends RequestLogPageLayout
{
    #[Hidden, FromContainer(RequestLogEntryRequest::class)]
    public RequestLogEntryRequest $request;

    /**
     * The request the address names, with the labels of its details.
     */
    #[DataResolver(RequestLogEntryPanelDataResolver::class)]
    public ClosureLazy|RequestLogEntryPanelData $requestLogEntry;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function panelTabs(): array
    {
        return [ChildScreenTabData::ofPage(self::class, ['entry' => $this->request->recordId()])];
    }

    /**
     * The page itself is the open panel.
     *
     * @return Option<class-string<self>>
     */
    #[Override]
    final protected function openPanelPage(): Option
    {
        return new Some(self::class);
    }
}
