<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Domains\QueryPlans\Attributes\ReadsWholeTable;
use App\Engine\Options\Option;
use App\Engine\RequestLog\Models\RequestLogEntry;
use App\Engine\RequestLog\Resources\RequestLogEntryResource;
use App\Http\Data\RequestLogData;
use App\Http\Data\RequestLogItemData;
use App\Http\Pages\Contracts\PageResolver;
use App\Http\Requests\SettingRequestLogRequest;
use Override;

/**
 * The newest requests the journal served, with the labels of their columns.
 *
 * @implements PageResolver<RequestLogData>
 */
#[ReadsWholeTable('a settings page over a log that is pruned to a set number of rows', ['request_log_entries'])]
final readonly class RequestLogDataResolver implements PageResolver
{
    /**
     * How many requests the section shows.
     */
    private const int SHOWN_ENTRIES = 200;

    public function __construct(private SettingRequestLogRequest $request, private ActorNameReader $names) {}

    /**
     * The newest requests, newest first, the one whose details are open marked.
     */
    #[Override]
    public function resolve(): RequestLogData
    {
        $entries = RequestLogEntry::query()->onlyListedColumns()->newestFirst()->limit(self::SHOWN_ENTRIES)->get();
        $actorIds = [];

        foreach ($entries as $entry) {
            foreach ($entry->actor_id as $actorId) {
                $actorIds[] = $actorId;
            }
        }

        $actorIds = array_values(array_unique($actorIds));
        $names = $this->names->namesOf($actorIds);

        $items = $entries->map(
            fn (RequestLogEntry $entry): RequestLogItemData => $this->itemOf($entry->asResource(), $names),
        );

        return RequestLogData::from([
            'items' => $items->values()->all(),
            'timeLabel' => __('core.pages.settings.request_log.time_label'),
            'requestLabel' => __('core.pages.settings.request_log.request_label'),
            'statusLabel' => __('core.pages.settings.request_log.status_label'),
            'durationLabel' => __('core.pages.settings.request_log.duration_label'),
            'emptyText' => __('core.pages.settings.request_log.empty_text'),
        ]);
    }

    /**
     * The request as a line of the log, with the address of its details.
     *
     * @param  RequestLogEntryResource  $entry
     * @param  array<string, string>  $names
     * @return RequestLogItemData
     */
    private function itemOf(RequestLogEntryResource $entry, array $names): RequestLogItemData
    {
        $actorName = $entry->actorId->flatMap(Option::fromArraysValue($names, ?));

        return RequestLogItemData::from([
            'entry' => $entry,
            'actorName' => $actorName->getOrElse(__('core.pages.settings.request_log.no_actor')),
            'href' => route('settings.request-log.show', $entry->id),
            'isOpen' => $entry->id === $this->request->entryId(),
        ]);
    }
}
