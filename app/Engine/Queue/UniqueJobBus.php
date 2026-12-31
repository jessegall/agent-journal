<?php

declare(strict_types=1);

namespace App\Engine\Queue;

use Illuminate\Bus\Dispatcher;
use Illuminate\Bus\UniqueLock;
use Illuminate\Container\Container;
use Illuminate\Contracts;
use Illuminate\Contracts\Queue\Factory;
use Illuminate\Contracts\Queue\Queue;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Foundation\Bus\PendingDispatch;
use Illuminate\Log\Context;
use Illuminate\Queue\SyncQueue;
use Override;

/**
 * Gives queued unique jobs sent through the bus the same uniqueness checks as Laravel's static dispatch.
 */
final class UniqueJobBus extends Dispatcher
{
    /**
     * Where the static dispatch notes the lock it took itself.
     */
    private const string LOCK_KEY = 'laravel_unique_job_key';

    /**
     * Has each request send its jobs with a bus of its own, as a job that runs at once gets its services from the
     * container the bus was made in.
     */
    public static function bindIn(Contracts\Container\Container $container): void
    {
        $container->scoped(Dispatcher::class, self::on(...));
    }

    /**
     * The bus on the queues of the running application, which keeps a job in line while Docker is away.
     */
    private static function on(Contracts\Container\Container $container): self
    {
        return new self($container, self::queueOn(...))->pipeThrough([ReturnWhileDockerIsAway::class]);
    }

    /**
     * The queue on the connection, of the application that runs now; the default one when none is named.
     */
    private static function queueOn(mixed $connection): Queue
    {
        return Container::getInstance()->make(Factory::class)->connection($connection);
    }

    /**
     * Queues the job, or leaves it out while the same one waits or runs. A job that runs at once is never left out: the
     * caller waits for what it does.
     *
     * @param  Queue  $queue
     * @param  object  $command
     * @return mixed
     */
    #[Override]
    protected function pushCommandToQueue($queue, $command): mixed
    {
        $isQueuedOnce = $command instanceof ShouldBeUnique && ! $queue instanceof SyncQueue;

        if (! $isQueuedOnce || $this->isLocked($command)) {
            return parent::pushCommandToQueue($queue, $command);
        }

        // Laravel dispatches when this temporary object is destroyed.
        new PendingDispatch($command);

        return null;
    }

    /**
     * Whether Laravel's pending dispatch already took the lock of this job.
     */
    private function isLocked(ShouldBeUnique $job): bool
    {
        $context = Container::getInstance()->make(Context\Repository::class);

        return $context->getHidden(self::LOCK_KEY) === UniqueLock::getKey($job);
    }
}
