<?php

declare(strict_types=1);

namespace Tests\Support\Journal;

use App\Engine\Sessions\TurnQueue;
use Closure;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Queue\Connectors\ConnectorInterface;
use Illuminate\Queue\NullQueue;
use Illuminate\Queue\QueueManager;
use Illuminate\Support\Testing\Fakes\QueueFake;
use Override;

/**
 * The queue of turns in a river of events: it keeps each job and runs none, so an agent exists and says nothing.
 */
final class KeptTurns extends NullQueue implements ConnectorInterface
{
    private const string DRIVER = 'kept-turns';

    /**
     * @var list<object>
     */
    private array $jobs = [];

    /**
     * Keeps the turns from now on; a queue the test faked stays as it is.
     */
    public static function install(Application $app): self
    {
        $turns = new self();
        $queues = $app->make('queue');

        if ($queues instanceof QueueFake) {
            return $turns;
        }

        $queues->addConnector(self::DRIVER, static fn (): self => $turns);

        $app->make('config')->set('queue.connections.'.TurnQueue::CONNECTION.'.driver', self::DRIVER);

        // The manager keeps the connection it made, and offers no way to let go of it.
        Closure::bind(function (): void {
            unset($this->connections[TurnQueue::CONNECTION]);
        }, $queues, QueueManager::class)();

        return $turns;
    }

    /**
     * The jobs that were put on the queue, the first first.
     *
     * @return list<object>
     */
    public function jobs(): array
    {
        return $this->jobs;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function connect(array $config): self
    {
        return $this;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function push($job, $data = '', $queue = null): mixed
    {
        $this->jobs[] = $job;

        return null;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function later($delay, $job, $data = '', $queue = null): mixed
    {
        return $this->push($job);
    }
}
