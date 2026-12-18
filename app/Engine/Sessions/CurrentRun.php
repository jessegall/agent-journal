<?php

declare(strict_types=1);

namespace App\Engine\Sessions;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Options\Option;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\Sessions\Models\DriverRun;
use Illuminate\Log\Context\Repository;

/**
 * Keeps the run behind the current request in Laravel's context, hidden from the logs, so a job the request queues carries
 * it too.
 */
final readonly class CurrentRun
{
    /**
     * The subject.
     */
    private const string SUBJECT = 'acting_run_subject';

    /**
     * The actor id.
     */
    private const string ACTOR_ID = 'acting_run_actor_id';

    /**
     * The run id.
     */
    private const string RUN_ID = 'acting_run_id';

    /**
     * The accepted stop.
     */
    private const string ACCEPTED_STOP = 'acting_run_accepted_stop';

    public function __construct(private Repository $context, private CurrentActor $current) {}

    /**
     * Keeps the run as the one the current request came from.
     */
    public function enter(DriverRun $run): void
    {
        $this->context->addHidden([
            self::SUBJECT => $run->subject,
            self::ACTOR_ID => $run->actor_id,
            self::RUN_ID => $run->id,
        ]);
    }

    /**
     * Notes that the run's program wanted to stop and the journal let it, so the words it closed with end its turn.
     */
    public function acceptStop(): void
    {
        $this->context->addHidden(self::ACCEPTED_STOP, true);
    }

    /**
     * Whether the run's program wanted to stop in the current request and the journal let it.
     */
    public function isStopAccepted(): bool
    {
        return $this->context->getHidden(self::ACCEPTED_STOP) === true;
    }

    /**
     * What the run works for; none outside a run, and none while another actor than the run's acts.
     *
     * @return Option<string>
     */
    public function subject(): Option
    {
        $runActorId = $this->context->getHidden(self::ACTOR_ID);
        $acting = $this->current->acting()->filter(static fn (Actor $actor): bool => $actor->getKey() === $runActorId);

        return $acting->flatMap(fn (): Option => Option::fromValue($this->context->getHidden(self::SUBJECT)));
    }

    /**
     * The run the current request came from; none outside a run, and none while another actor than the run's acts.
     *
     * @return Option<RunOrigin>
     */
    public function origin(): Option
    {
        return $this->subject()->flatMap($this->originOf(...));
    }

    /**
     * The run behind the request, working for the subject; none when the context names no run.
     *
     * @param  string  $subject
     * @return Option<RunOrigin>
     */
    private function originOf(string $subject): Option
    {
        $runId = Option::fromValue($this->context->getHidden(self::RUN_ID));
        $actorId = $this->current->actor()->getKey();

        return $runId->map(static fn (string $id): RunOrigin => new RunOrigin($id, $actorId, $subject));
    }
}
