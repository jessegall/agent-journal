<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings;

use App\Http\Data\SystemLogEntryPanelData;
use App\Http\Pages\Contracts\PageResolver;
use App\Http\Requests\SettingSystemLogShowRequest;
use Override;

/**
 * The entry of the system log the address names, with the labels of its details.
 *
 * @implements PageResolver<SystemLogEntryPanelData>
 */
final readonly class SystemLogEntryPanelDataResolver implements PageResolver
{
    public function __construct(private SettingSystemLogShowRequest $request) {}

    /**
     * The entry with what the panel calls each of its details.
     */
    #[Override]
    public function resolve(): SystemLogEntryPanelData
    {
        $record = $this->request->record();
        $shown = count($record->logged_times);
        $eachTime = $record->times_logged > $shown ? 'newest_times_label' : 'each_time_label';

        $counts = [
            'count' => $shown,
            'total' => $record->times_logged,
        ];

        return SystemLogEntryPanelData::builder()
            ->entry($record->asResource())
            ->severityLabel(__('core.pages.settings.system_log.severity_label'))
            ->sourceLabel(__('core.pages.settings.system_log.source_label'))
            ->timesLabel(__('core.pages.settings.system_log.times_label'))
            ->firstLabel(__('core.pages.settings.system_log.first_label'))
            ->lastLabel(__('core.pages.settings.system_log.last_label'))
            ->eachTimeLabel(__("core.pages.settings.system_log.{$eachTime}", $counts))
            ->exceptionLabel(__('core.pages.settings.system_log.exception_label'))
            ->fileLabel(__('core.pages.settings.system_log.file_label'))
            ->dataLabel(__('core.pages.settings.system_log.data_label'))
            ->traceLabel(__('core.pages.settings.system_log.trace_label'))
            ->build();
    }
}
