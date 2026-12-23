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
use Illuminate\Log\Context;
use Illuminate\Queue\Events\UniqueJobSkipped;
use Illuminate\Queue\SyncQueue;
use Override;
use Throwable;

/**
 * Sends every job of the journal, and queues a job marked unique once until it ended. Laravel itself looks at that mark
 * only when a job is sent by its static dispatch.
 */
final class UniqueJobDispatcher extends Dispatcher
{
    /**
     * Where the static dispatch notes the lock it took itself.
     */
    private const string LOCK_KEY = 'laravel_unique_job_key';

    /**
     * Has the container send every job with this dispatcher.
     */
    public static function bindIn(Contracts\Container\Container $container): void
    {
        $container->extend(Dispatcher::class, static fn (Dispatcher $jobs, Container $app): self => self::on($app));
    }

    /**
     * The dispatcher on the queues of the running application.
     */
    private static function on(Contracts\Container\Container $container): self
    {
        return new self($container, static function (string|null $connection = null): Queue {
            return Container::getInstance()->make(Factory::class)->connection($connection);
        });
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

        $app = Container::getInstance();
        $locks = new UniqueLock($app->make(Contracts\Cache\Repository::class));

        if (! $locks->acquire($command)) {
            $app->make(Contracts\Events\Dispatcher::class)->dispatch(new UniqueJobSkipped($command));

            return null;
        }

        try {
            return parent::pushCommandToQueue($queue, $command);
        } catch (Throwable $failure) {
            $locks->release($command);

            throw $failure;
        }
    }

    /**
     * Whether the static dispatch already took the lock of this job.
     */
    private function isLocked(ShouldBeUnique $job): bool
    {
        $context = Container::getInstance()->make(Context\Repository::class);

        return $context->getHidden(self::LOCK_KEY) === UniqueLock::getKey($job);
    }
}
