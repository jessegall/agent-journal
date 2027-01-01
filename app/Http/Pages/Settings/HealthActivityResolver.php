<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Health\AgentActivityReader;
use App\Http\Data\Health\AgentActivityData;
use App\Http\Health\AgentActivityPage;
use App\Http\Pages\Contracts\PageResolver;
use Override;

/**
 * What the agents do on the machines of the viewer, for the Health section.
 *
 * @implements PageResolver<AgentActivityData>
 */
final readonly class HealthActivityResolver implements PageResolver
{
    public function __construct(
        private CurrentActor $viewer,
        private AgentActivityReader $activity,
        private AgentActivityPage $page,
    ) {}

    /**
     * One page of the agents, the busiest first.
     */
    #[Override]
    public function resolve(): AgentActivityData
    {
        return $this->page->of($this->activity->ofUser($this->viewer->actor()->actorId()));
    }
}
