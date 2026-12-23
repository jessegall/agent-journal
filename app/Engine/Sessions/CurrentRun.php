<?php

declare(strict_types=1);

namespace App\Engine\Sessions;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Options\Option;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\Sessions\Resources\DriverRunResource;
use Illuminate\Log\Context\Repository;
use Override;

/**
 * Keeps the run behind the current request in Laravel's context, hidden from the logs, so a job the request queues carries
 * it too.
 */
final readonly class CurrentRun implements Contracts\CurrentRun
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

    public function __construct(private Repository $context, private CurrentActor $current) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function enter(DriverRunResource $run): void
    {
        $this->context->addHidden([
            self::SUBJECT => $run->subject,
            self::ACTOR_ID => $run->actorId,
            self::RUN_ID => $run->id,
        ]);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function subject(): Option
    {
        $runActorId = Option::fromValue($this->context->getHidden(self::ACTOR_ID));

        // Without a run nobody has to be looked up, as reading who acts may ask the database.
        return $runActorId->filter($this->isActing(...))->flatMap(
            fn (): Option => Option::fromValue($this->context->getHidden(self::SUBJECT)),
        );
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function origin(): Option
    {
        return $this->subject()->flatMap($this->originOf(...));
    }

    /**
     * Whether the actor is the one who acts now.
     */
    private function isActing(string $actorId): bool
    {
        return $this->current->acting()
            ->filter(static fn (Actor $actor): bool => $actor->actorId() === $actorId)
            ->isDefined();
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
        $actorId = $this->current->actor()->actorId();

        return $runId->map(static fn (string $id): RunOrigin => new RunOrigin($id, $actorId, $subject));
    }
}
