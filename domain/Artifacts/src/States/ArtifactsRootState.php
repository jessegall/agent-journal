<?php

declare(strict_types=1);

namespace Domain\Artifacts\States;

use App\Engine\States\ActorState;
use App\Engine\States\Attributes\ForActor;
use App\Engine\States\Attributes\State;
use App\Engine\States\WakeLine;
use Domain\Artifacts\Events\ArtifactScreensMade;
use Domain\Artifacts\Support\ScreensReport;
use Domain\Core\Agents\AgentActorType;
use Generator;

/**
 * Notifies an agent what the screens of its publish do not show.
 */
#[State(AgentActorType::class, 'artifacts.root', isRoot: true)]
final class ArtifactsRootState extends ActorState
{
    public function __construct(private readonly ScreensReport $report) {}

    /**
     * Has the agent that published get one notice of what its screens leave out.
     *
     * @param  ArtifactScreensMade  $event
     * @return Generator<mixed, WakeLine>
     */
    #[ForActor('publisherId')]
    public function onArtifactScreensMade(ArtifactScreensMade $event): Generator
    {
        if ($event->publisherId !== $this->actorId) {
            return;
        }

        foreach ($this->report->noticeOf($event) as $notice) {
            yield new WakeLine(
                $notice->source(),
                $notice->text(),
                $notice->messageInboxId(),
                $notice->messageVersion(),
            );
        }
    }
}
