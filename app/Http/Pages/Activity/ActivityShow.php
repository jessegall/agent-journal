<?php

declare(strict_types=1);

namespace App\Http\Pages\Activity;

use App\Http\Pages\Activity\Partials\ActivityFeedPart;

use App\Http\Pages\Page;

use App\Agents\Activity\Data\ActivityWindowData;
use App\Http\Components\Layout\LayoutTree;
use App\Http\Components\Native\NativePage;

/**
 * What the agents of this project did, newest at the bottom, drawn whole by the feed part that merges every pushed read.
 */
final readonly class ActivityShow extends Page
{
    public function of(ActivityWindowData $activity): LayoutTree
    {
        return NativePage::of(
            'activity',
            ActivityFeedPart::from(['key' => 'activity-feed-part', 'props' => $activity]),
        );
    }
}
