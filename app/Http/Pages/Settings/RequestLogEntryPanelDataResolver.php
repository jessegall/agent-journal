<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings;

use App\Engine\RequestLog\Resources\RequestLogEntryResource;
use App\Http\Data\LabelledTextData;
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
        $record = $this->request->record();
        $entry = $record->asResource();
        $contents = $this->contentsOf($entry);

        return RequestLogEntryPanelData::from([
            'entry' => $entry,
            'methodLabel' => __('core.pages.settings.request_log.method_label'),
            'pathLabel' => __('core.pages.settings.request_log.path_label'),
            'statusLabel' => __('core.pages.settings.request_log.status_label'),
            'durationLabel' => __('core.pages.settings.request_log.duration_label'),
            'timeLabel' => __('core.pages.settings.request_log.time_label'),
            'contents' => $contents,
        ]);
    }

    /**
     * What was sent and answered, each under its heading; what is not there is left out.
     *
     * @param  RequestLogEntryResource  $entry
     * @return list<LabelledTextData>
     */
    private function contentsOf(RequestLogEntryResource $entry): array
    {
        $texts = [
            'payload' => $entry->requestBody,
            'response' => $entry->responseBody,
            'request_headers' => $entry->requestHeaders,
            'response_headers' => $entry->responseHeaders,
        ];

        $contents = [];

        foreach ($texts as $name => $text) {
            foreach ($text as $kept) {
                $contents[] = LabelledTextData::from([
                    'heading' => __("core.pages.settings.request_log.{$name}"),
                    'text' => $kept,
                ]);
            }
        }

        return $contents;
    }
}
