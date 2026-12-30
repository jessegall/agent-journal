<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings;

use App\Http\Data\ListFiltersData;
use App\Http\Data\ListSearchData;
use App\Http\Data\PageLinkData;
use App\Http\Data\SystemLogData;
use App\Http\Filters\SystemLogFilter;
use App\Http\Pages\Contracts\PageResolver;
use App\Http\Support\ListPageAddress;
use Override;

/**
 * The filters and the search of the system log, and its words.
 *
 * @implements PageResolver<SystemLogData>
 */
final readonly class SystemLogDataResolver implements PageResolver
{
    public function __construct(private ListPageAddress $list) {}

    /**
     * What stands around the entries, for the address the page is at.
     */
    #[Override]
    public function resolve(): SystemLogData
    {
        $isNarrowed = $this->list->listValues() !== [];
        $emptyText = $isNarrowed ? 'no_match' : 'empty_text';

        return SystemLogData::from([
            'filters' => $this->filters(),
            'severityLabel' => __('core.pages.settings.system_log.severity_label'),
            'messageLabel' => __('core.pages.settings.system_log.message_label'),
            'timesLabel' => __('core.pages.settings.system_log.times_label'),
            'timeLabel' => __('core.pages.settings.system_log.time_label'),
            'emptyText' => __("core.pages.settings.system_log.{$emptyText}"),
        ]);
    }

    /**
     * The links to each filter, and the search.
     */
    private function filters(): ListFiltersData
    {
        $search = ListSearchData::ofRequest(
            $this->list,
            __('core.pages.settings.system_log.search_label'),
            __('core.pages.settings.system_log.no_match'),
        );

        $choices = array_map($this->choiceOf(...), SystemLogFilter::cases());

        return ListFiltersData::ofChoices($this->list->linkWith([]), $choices, $search);
    }

    /**
     * The link that shows the log with the filter.
     */
    private function choiceOf(SystemLogFilter $filter): PageLinkData
    {
        $href = $this->list->linkWith([ListPageAddress::FILTER => $filter->value]);

        return PageLinkData::of($filter->label(), $href, SystemLogFilter::chosenAt($this->list)->is($filter));
    }
}
