<?php

declare(strict_types=1);

namespace App\Http\Pages\Activity;

use App\Agents\Activity\Data\ActivityWindowData;
use App\Support\Layout\DeclaredLayoutData;
use App\Support\Layout\LayoutNativeData;
use App\Support\Layout\NativePage;

/**
 * What the agents of this project did, newest at the bottom, drawn whole by the feed part that merges every pushed read.
 */
final readonly class ActivityShow extends ActivityPage
{
    public function of(ActivityWindowData $activity): DeclaredLayoutData
    {
        return NativePage::of(
            'activity',
            LayoutNativeData::build()->component('web/ActivityFeedPart')->props($activity)->finish(),
        );
    }
}
