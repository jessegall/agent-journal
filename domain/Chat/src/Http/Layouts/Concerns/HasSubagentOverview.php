<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Layouts\Concerns;

use Domain\Chat\Data\SubagentOverviewData;
use Domain\Chat\Http\Layouts\ChatSubagentPageLayout;
use Domain\Chat\Http\Resolvers\SubagentOverviewDataResolver;
use Inertia\LiveProp;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;

/**
 * The overview of a subagent, which its overview tab and its own address both show.
 *
 * @phpstan-require-extends ChatSubagentPageLayout
 */
trait HasSubagentOverview
{
    #[Hidden, FromContainer(SubagentOverviewDataResolver::class)]
    public SubagentOverviewDataResolver $overviews;

    /**
     * The subagent at a glance, read again as its work changes.
     */
    #[Computed]
    public LiveProp|SubagentOverviewData $subagentOverview {
        get => $this->liveOfSubagent($this->overviews->resolve(...), $this->overviews->reloadSignals());
    }
}
