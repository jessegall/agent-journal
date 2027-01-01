<?php

declare(strict_types=1);

namespace App\Engine\Recordings;

use App\Engine\Bus\Contracts\MessageRecorder;
use App\Engine\Recordings\Enums\RecordedType;
use App\Engine\Sessions\TurnQueue;
use Illuminate\Container\Container;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Queue\Events\JobFailed;
use Illuminate\Queue\Events\JobProcessed;
use Illuminate\Queue\Events\JobProcessing;
use Illuminate\Queue\Events\JobQueueing;

/**
 * Follows the queued jobs of a program, so a recording knows which chains still go on in one.
 */
final readonly class ChainFollower
{
    /**
     * Listens to the jobs of the program.
     */
    public static function listenOn(Dispatcher $events): void
    {
        $events->listen(JobProcessing::class, self::onProcessing(...));
        $events->listen(JobQueueing::class, self::onQueueing(...));
        $events->listen([JobProcessed::class, JobFailed::class], self::onEnded(...));
    }

    /**
     * Has a turn of an agent follow from nothing: a test that plays the recording runs no turns.
     */
    private static function onProcessing(JobProcessing $event): void
    {
        if ($event->connectionName === TurnQueue::CONNECTION) {
            Container::getInstance()->make(RecordedCause::class)->forget();
        }
    }

    /**
     * Notes a job before a worker can take it.
     */
    private static function onQueueing(JobQueueing $event): void
    {
        if ($event->connectionName === TurnQueue::CONNECTION) {
            return;
        }

        $payload = $event->payload();

        self::recorder()->note(
            RecordedType::JobQueued,
            $payload['displayName'],
            $payload['uuid'],
            (int) $event->delay,
        );
    }

    /**
     * Notes a job that ended, also by failing for good. One put back in line still goes on.
     */
    private static function onEnded(JobProcessed|JobFailed $event): void
    {
        if ($event instanceof JobFailed || ! $event->job->isReleased()) {
            self::recorder()->note(RecordedType::JobEnded, $event->job->resolveName(), (string) $event->job->uuid());
        }
    }

    /**
     * The recorder of the request or job that runs now.
     */
    private static function recorder(): RunningRecorder
    {
        /**
         * @var MessageRecorder $recorder
         */
        $recorder = Container::getInstance()->make(MessageRecorder::class);

        assert($recorder instanceof RunningRecorder);

        return $recorder;
    }
}
