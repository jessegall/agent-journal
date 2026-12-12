<?php

declare(strict_types=1);

namespace App\Engine\Sessions;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Sessions\Models\DriverRun;
use Illuminate\Log\Context\Repository;
use PhpOption\Option;

/**
 * Keeps the run behind the current request in Laravel's context, hidden from the logs, so a job the request queues carries
 * it too.
 */
final readonly class CurrentRun
{
    private const string SUBJECT = 'acting_run_subject';

    private const string ACTOR_ID = 'acting_run_actor_id';

    public function __construct(private Repository $context, private CurrentActor $current) {}

    /**
     * Keeps the run as the one the current request came from.
     */
    public function enter(DriverRun $run): void
    {
        $this->context->addHidden([self::SUBJECT => $run->subject, self::ACTOR_ID => $run->actor_id]);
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
}
