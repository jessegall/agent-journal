<?php

declare(strict_types=1);

namespace App\Bus\Answers;

use App\Bus\Contracts\AnswerOrigin;
use App\Bus\EventUnit;
use App\Bus\Exceptions\EventUnitRefused;
use App\Bus\OutsideCommandAllowance;
use App\States\Contracts\Events\Event;
use App\Support\ActiveEventUnits;
use App\Support\Reflection\Contracts\ReflectorFactory;
use Generator;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Database\ConnectionInterface;

/**
 * Makes the answer frames of producers: a resolved command handler named by the method that declares handle, a
 * required transaction listener, and a held callback driven inside its scope, each with the answer work of the
 * transaction attempt it runs in.
 */
final readonly class AnswerFrames
{
    public function __construct(
        private ActiveEventUnits $units,
        private ConnectionInterface $database,
        private ChildCommands $children,
        private OutsideCommandAllowance $outsideCommands,
        private Dispatcher $events,
        private ReflectorFactory $reflectors,
    ) {}

    public function forHandler(object $handler): AnswerFrame
    {
        $declaring = $this->reflectors->make($handler)->method('handle')->declaringClass()->name();

        return $this->forOrigin(ProducerAnswerOrigin::forHandler("{$declaring}::handle", $this->children));
    }

    /**
     * The frame of any producer's origin, with the answer work of the attempt open now.
     */
    public function forOrigin(AnswerOrigin $origin): AnswerFrame
    {
        $work = $this->units->workFor($this->database)->getOrCall(AnswerWork::outsideUnit(...));

        return new AnswerFrame($origin, $work);
    }

    /**
     * The frame of a required transaction listener inside the unit taking its fact; a listener outside an open unit
     * is refused.
     *
     * @throws EventUnitRefused
     */
    public function forRequiredListener(object $listener, string $method, EventUnit $unit): AnswerFrame
    {
        $declaring = $this->reflectors->make($listener)->method($method)->declaringClass()->name();
        $origin = ProducerAnswerOrigin::forListener("{$declaring}::{$method}", $this->children);

        $work = $this->units->workOf($unit)->getOrThrow(EventUnitRefused::answerOutsideUnit($origin->method()));

        return new AnswerFrame($origin, $work);
    }

    /**
     * Runs the callable once, inside the scope its caller holds: a generator it returns is driven at once, before the
     * scope ends, and answers its terminal; any other return stays as it is.
     *
     * @template TResult
     *
     * @param  callable(): TResult  $work
     * @return TResult|mixed
     */
    public function driveScoped(callable $work): mixed
    {
        $returned = $work();

        if (! $returned instanceof Generator) {
            return $returned;
        }

        $frame = $this->forOrigin(ProducerAnswerOrigin::forListener('held work', $this->children));

        return HandlerAnswer::drive(
            $frame,
            $returned,
        );
    }

    /**
     * Gives the open attempt one fact for after its commit, as an AfterCommit part, for a helper whose callers are no
     * producers: it takes its place in the unit's ordered stream at once.
     */
    public function afterCommit(Event $fact): void
    {
        // Seeding that writes outside a command, as the database seeder and a test's own seeding may, has no attempt
        // to hold the fact, so it goes out at once, as its rows are kept at once.
        if ($this->units->activeFor($this->database)->isEmpty() && $this->outsideCommands->isAllowed()) {
            $this->events->dispatch($fact);

            return;
        }

        $this->driveScoped(static fn (): Generator => yield new AfterCommit($fact));
    }
}
