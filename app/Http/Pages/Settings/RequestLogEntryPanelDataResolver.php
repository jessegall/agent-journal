<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings;

use App\Http\Data\RequestLogEntryPanelData;
use App\Http\Pages\Contracts\PageResolver;
use App\Http\Requests\RequestLogEntryRequest;
use Override;

/**
 * The served request the address names, with the labels of its details.
 *
 * @implements PageResolver<RequestLogEntryPanelData>
 */
final readonly class RequestLogEntryPanelDataResolver implements PageResolver
{
    public function __construct(private RequestLogEntryRequest $request) {}

    /**
     * The request and the labels of its method, path, status, duration and time.
     */
    #[Override]
    public function resolve(): RequestLogEntryPanelData
    {
        return RequestLogEntryPanelData::from([
            'entry' => $this->request->record()->asResource(),
            'methodLabel' => __('core.pages.settings.request_log.method_label'),
            'pathLabel' => __('core.pages.settings.request_log.path_label'),
            'statusLabel' => __('core.pages.settings.request_log.status_label'),
            'durationLabel' => __('core.pages.settings.request_log.duration_label'),
            'timeLabel' => __('core.pages.settings.request_log.time_label'),
        ]);
    }
}
