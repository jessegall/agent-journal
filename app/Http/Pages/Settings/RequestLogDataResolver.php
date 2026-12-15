<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings;

use App\Engine\RequestLog\RequestLogReader;
use App\Http\Data\RequestLogData;
use App\Http\Pages\Contracts\PageResolver;
use Override;

/**
 * The newest requests the journal served, with the labels of their columns.
 *
 * @implements PageResolver<RequestLogData>
 */
final readonly class RequestLogDataResolver implements PageResolver
{
    /**
     * How many requests the section shows.
     */
    private const int SHOWN_ENTRIES = 200;

    public function __construct(private RequestLogReader $reader) {}

    /**
     * The newest requests, newest first.
     */
    #[Override]
    public function resolve(): RequestLogData
    {
        return RequestLogData::from([
            'entries' => $this->reader->newest(self::SHOWN_ENTRIES),
            'timeLabel' => __('core.pages.settings.request_log.time_label'),
            'requestLabel' => __('core.pages.settings.request_log.request_label'),
            'statusLabel' => __('core.pages.settings.request_log.status_label'),
            'durationLabel' => __('core.pages.settings.request_log.duration_label'),
            'emptyText' => __('core.pages.settings.request_log.empty_text'),
        ]);
    }
}
