<?php

declare(strict_types=1);

namespace App\Engine\Health\Gauges;

use App\Engine\Health\Contracts\HealthGauge;
use App\Engine\Health\Data\HealthCauseData;
use App\Engine\Health\Dto\HealthReading;
use App\Engine\Health\Enums\HealthMeasure;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Illuminate\Container\Attributes\Config;
use Illuminate\Contracts\Queue\Factory;
use Override;

/**
 * Reads how many jobs wait for a worker, over all queues of the journal together.
 */
final readonly class QueueGauge implements HealthGauge
{
    /**
     * How many jobs may wait.
     */
    private const int LIMIT = 100;

    /**
     * The driver of the queues the workers of the journal take jobs from.
     */
    private const string WORKED_DRIVER = 'redis';

    /**
     * @param  Factory  $queues
     * @param  array<string, array<string, mixed>>  $connections
     */
    public function __construct(
        private Factory $queues,
        #[Config('queue.connections')]
        private array $connections,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function read(): Option
    {
        $sizes = $this->sizes();

        arsort($sizes);

        $causes = array_map(self::causeOf(...), array_keys($sizes), $sizes);

        return new Some(new HealthReading(HealthMeasure::Queue, array_sum($sizes), self::LIMIT, $causes));
    }

    /**
     * How many jobs wait in each queue that is not empty.
     *
     * @return array<string, int>
     */
    private function sizes(): array
    {
        $sizes = [];

        foreach ($this->connections as $connection => $config) {
            if ($config['driver'] === self::WORKED_DRIVER) {
                $sizes[(string) $config['queue']] = $this->queues->connection($connection)->pendingSize();
            }
        }

        return array_filter($sizes);
    }

    /**
     * The queue with how many jobs wait in it.
     */
    private static function causeOf(string $queue, int $size): HealthCauseData
    {
        return HealthCauseData::of($queue, (string) $size, [], new Some(route('settings.services')));
    }
}
