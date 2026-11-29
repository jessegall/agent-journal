<?php

declare(strict_types=1);

namespace App\Bus\Answers;

use App\Bus\Contracts\AnswerOrigin;
use App\Contracts\Events\Event;
use App\Bus\EventUnit;
use App\Bus\Exceptions\EventUnitRefused;
use App\Support\ActiveEventUnits;
use Generator;
use Illuminate\Database\ConnectionInterface;
use ReflectionMethod;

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
    ) {}

    public function forHandler(object $handler): AnswerFrame
    {
        $declaring = new ReflectionMethod($handler, 'handle')->getDeclaringClass()->getName();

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
     * The frame of a required transaction listener inside the unit draining its fact; a listener outside an open unit
     * is refused.
     *
     * @throws EventUnitRefused
     */
    public function forRequiredListener(object $listener, string $method, EventUnit $unit): AnswerFrame
    {
        $declaring = new ReflectionMethod($listener, $method)->getDeclaringClass()->getName();
        $origin = ProducerAnswerOrigin::forListener("{$declaring}::{$method}", $this->children);

        return new AnswerFrame($origin, $this->units->workOf($unit)->getOrThrow(
            EventUnitRefused::answerOutsideUnit($origin->method()),
        ));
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

        return HandlerAnswer::drive(
            $this->forOrigin(ProducerAnswerOrigin::forListener('held work', $this->children)),
            $returned,
        );
    }

    /**
     * Gives the open attempt one fact for after its commit, as an AfterCommit part, for a helper whose callers are no
     * producers: it takes its place in the unit's ordered stream at once.
     */
    public function afterCommit(Event $fact): void
    {
        $this->driveScoped(static fn (): Generator => yield new AfterCommit($fact));
    }
}
