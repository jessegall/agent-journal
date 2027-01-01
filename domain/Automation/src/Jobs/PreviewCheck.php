<?php

declare(strict_types=1);

namespace Domain\Automation\Jobs;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Records\RecordReference;
use Domain\Automation\Broadcasts\CheckPreviewShown;
use Domain\Automation\Data\CheckResultData;
use Domain\Automation\Data\CheckTriggerData;
use Domain\Automation\Dto\BoundedCheck;
use Domain\Automation\Enums\CheckStatus;
use Domain\Automation\Support\CheckExecutions;
use Domain\Automation\Support\CheckRunnerRegistry;
use Domain\Automation\Support\PlaceAccessRegistry;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\Attributes\Connection;
use Illuminate\Queue\Attributes\FailOnTimeout;
use Illuminate\Queue\Attributes\Queue;

/**
 * Runs a trial of an unsaved check without triggering an automation.
 */
#[FailOnTimeout]
#[Queue('checks'), Connection('checks')]
final readonly class PreviewCheck implements ShouldBeEncrypted, ShouldQueue
{
    public string $connection;

    public int $tries;

    public int $timeout;

    public function __construct(
        public string $trial,
        public string $viewerId,
        public string $place,
        public CheckTriggerData $trigger,
        public string $attempt,
    ) {
        $this->connection = 'long';
        $this->tries = 1;
        $this->timeout = BoundedCheck::JOB_SECONDS_LIMIT;
    }

    /**
     * Runs the preview if the viewer still has access to its place and target.
     */
    public function handle(
        ActorResolver $actors,
        PlaceAccessRegistry $places,
        CheckRunnerRegistry $checks,
        Dispatcher $events,
    ): void {
        $actor = $actors->actorOf($this->viewerId);
        $place = RecordReference::fromText($this->place);

        if (! $places->mayWrite($actor, $place)) {
            throw new AuthorizationException();
        }

        $result = $checks->runReserved($actor, $this->trigger, $this->attempt);

        $events->dispatch(new CheckPreviewShown($this->viewerId, $this->trial, $result));
    }

    /**
     * Lets the editor show a failure even when a worker could not finish the preview.
     */
    public function failed(): void
    {
        app(CheckExecutions::class)->finish($this->trigger, $this->attempt);

        $result = CheckResultData::from([
            'status' => CheckStatus::CouldNotRun,
            'reason' => __('automation.check.reason.cannot_start'),
        ]);

        app(Dispatcher::class)->dispatch(new CheckPreviewShown($this->viewerId, $this->trial, $result));
    }
}
