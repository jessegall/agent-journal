<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings;

use App\Engine\Options\Option;
use App\Engine\SystemLog\Models\SystemLogEntry;
use App\Http\Data\ListFiltersData;
use App\Http\Data\ListSearchData;
use App\Http\Data\PageLinkData;
use App\Http\Data\SystemLogData;
use App\Http\Data\SystemLogItemData;
use App\Http\Filters\SystemLogFilter;
use App\Http\Pages\Contracts\PageResolver;
use App\Http\Requests\ListPageRequest;
use App\Http\Requests\SystemLogEntryRequest;
use Override;

/**
 * The newest entries of the system log that the filter and the search leave.
 *
 * @implements PageResolver<SystemLogData>
 */
final readonly class SystemLogDataResolver implements PageResolver
{
    /**
     * How many entries the section shows.
     */
    private const int SHOWN_ENTRIES = 200;

    public function __construct(
        private ListPageRequest $list,
        private SystemLogEntryRequest $opened,
    ) {}

    /**
     * The entries, the one logged last first, the one whose details are open marked.
     */
    #[Override]
    public function resolve(): SystemLogData
    {
        $query = SystemLogEntry::query()->newestFirst()->containingWords($this->list->searchWords());

        $this->chosenFilter()->filter($query);

        $items = $query->limit(self::SHOWN_ENTRIES)->get()->map($this->itemOf(...));
        $isNarrowed = $this->list->listValues() !== [];
        $emptyText = $isNarrowed ? 'no_match' : 'empty_text';

        return SystemLogData::from([
            'items' => $items->values()->all(),
            'filters' => $this->filters(),
            'severityLabel' => __('core.pages.settings.system_log.severity_label'),
            'messageLabel' => __('core.pages.settings.system_log.message_label'),
            'timesLabel' => __('core.pages.settings.system_log.times_label'),
            'timeLabel' => __('core.pages.settings.system_log.time_label'),
            'emptyText' => __("core.pages.settings.system_log.{$emptyText}"),
        ]);
    }

    /**
     * The entry as a line of the log, marked when its details are open.
     */
    private function itemOf(SystemLogEntry $entry): SystemLogItemData
    {
        $item = SystemLogItemData::from($entry->asResource());

        if ($entry->id === $this->opened->recordId()) {
            return $item->opened();
        }

        return $item;
    }

    /**
     * The filter the address names, or the one that shows everything.
     */
    private function chosenFilter(): SystemLogFilter
    {
        return $this->list->filterValue()
            ->flatMap(static fn (string $value): Option => Option::fromValue(SystemLogFilter::tryFrom($value)))
            ->getOrElse(SystemLogFilter::All);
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
        $href = $this->list->linkWith([ListPageRequest::FILTER => $filter->value]);

        return PageLinkData::of($filter->label(), $href, $this->chosenFilter()->is($filter));
    }
}
