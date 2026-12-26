<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Layouts\Concerns;

use Domain\Chat\Data\StartedAgentOverviewData;
use Domain\Chat\Http\Layouts\StartedAgentPageLayout;
use Domain\Chat\Http\Resolvers\StartedAgentOverviewDataResolver;
use Inertia\LiveProp;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;

/**
 * The overview of a child agent, which its overview tab and its own address both show.
 *
 * @phpstan-require-extends StartedAgentPageLayout
 */
trait HasStartedAgentOverview
{
    #[Hidden, FromContainer(StartedAgentOverviewDataResolver::class)]
    public StartedAgentOverviewDataResolver $overviews;

    /**
     * The child agent at a glance, read again as its work changes.
     */
    #[Computed]
    public LiveProp|StartedAgentOverviewData $childOverview {
        get => $this->liveOfChild($this->overviews->resolve(...), $this->overviews->reloadSignals());
    }
}
