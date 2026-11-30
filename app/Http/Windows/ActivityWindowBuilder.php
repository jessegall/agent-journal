<?php

declare(strict_types=1);

namespace App\Http\Windows;

use App\Agents\Activity\Data\ActivityPaneData;
use App\Hosts\Contracts\ServedEnvironment;
use App\Models\Agents\ActivityEntry;
use App\Http\Components\Collection\LayoutRowData;
use App\Web\Creation\Contracts\ContextWindowBuilder;
use App\Web\Creation\SurfaceContext;
use App\Web\Creation\SurfaceAttributeMap;
use App\Web\Values\PaneExcerpt;

final readonly class ActivityWindowBuilder implements ContextWindowBuilder
{
    public function __construct(private ServedEnvironment $served, private SurfaceAttributeMap $policies) {}

    public function build(SurfaceContext $context): ActivityWindow
    {
        $props = $this->pane();

        return ActivityWindow::from([
            'key' => $context->window?->name() ?? 'web-activitywindow',
            'props' => $props,
        ]);
    }

    private function pane(): ActivityPaneData
    {
        $policy = $this->policies->forType(ActivityPaneData::class);

        $entries = ActivityEntry::query()
            ->newestBefore($this->served->environmentId(), null)
            ->limit($policy->limitFor('items'))
            ->get(['id', 'occurred_at', 'type', 'subject']);

        $items = array_values($entries->map(fn (ActivityEntry $entry) => LayoutRowData::build()
            ->key($entry->id)
            ->label(PaneExcerpt::of("{$entry->type->verb()} {$entry->subject}"))
            ->detail($entry->occurred_at->toIso8601String())
            ->finish())->all());

        return ActivityPaneData::build()
            ->items($items)
            ->fullUrl(route('web.activity', absolute: false))
            ->finish();
    }
}
