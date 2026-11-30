<?php

declare(strict_types=1);

namespace App\Http\Pages\Activity;

use App\Web\Creation\SurfaceContext;

use App\Actors\Contracts\ActorLabels;
use App\Agents\Activity\Data\ActivityEventData;
use App\Agents\Activity\Data\ActivityWindowData;
use App\Hosts\Contracts\ServedEnvironment;
use App\Http\Pages\Activity\Show as ActivityPageData;
use App\Http\Pages\Activity\ActivityShow;
use App\Http\Requests\ActivityWindowRequest;
use App\Models\Agents\ActivityEntry;
use App\Reads\PageFormRequests;
use App\Support\ActorNames;
use App\Web\Creation\Contracts\ContextPageBuilder;
use Illuminate\Http\Request;

/**
 * The Activity window's feed: the newest entries of the environment served, or, with before, the ones older than
 * that entry, sent oldest first with every level, since the window filters levels itself.
 */
final readonly class ShowBuilder implements ContextPageBuilder
{
    public function __construct(
        private ServedEnvironment $served,
        private PageFormRequests $requests,
        private ActorLabels $labels,
        private ActivityShow $layout,
    ) {}

    public function build(SurfaceContext $context): ActivityPageData
    {
        $visit = $context->visit();

        return ActivityPageData::build()->shown($this->layout->of($this->activity($visit)))->finish();
    }

    private function activity(Request $visit): ActivityWindowData
    {
        $input = $this->requests->forVisit(ActivityWindowRequest::class, $visit);

        $environmentId = $this->served->environmentId();
        $before = $input->before();
        $cursor = $before === '' ? null : ActivityEntry::query()->whereKey($before)->firstOption()->getOrElse(null);

        $read = ActivityEntry::query()
            ->newestBefore($environmentId, $cursor)
            ->limit(ActivityEntry::READ_ENTRY_LIMIT + 1)
            ->get()
            ->all();

        $page = array_reverse(array_slice($read, 0, ActivityEntry::READ_ENTRY_LIMIT));
        $labels = $this->labels->labelsFor(array_map(fn (ActivityEntry $entry) => $entry->actor(), $page));

        return ActivityWindowData::build()
            ->hasOlder(count($read) > ActivityEntry::READ_ENTRY_LIMIT)
            ->events(array_map(fn (ActivityEntry $entry) => $this->event($entry, $labels), $page))
            ->finish();
    }

    private function event(ActivityEntry $entry, ActorNames $labels): ActivityEventData
    {
        return ActivityEventData::from([
            'id' => $entry->id,
            'occurredAt' => $entry->occurred_at->toIso8601String(),
            'level' => $entry->level->value,
            'icon' => $entry->type->icon(),
            'who' => $labels->nameOf($entry->actor()) ?? '',
            'text' => "{$entry->type->verb()} {$entry->subject}",
            'found' => $entry->found ?? [],
        ]);
    }
}
