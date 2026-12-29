<?php

declare(strict_types=1);

namespace App\Engine\RequestLog\Queries;

use App\Engine\Domains\QueryLimit;
use App\Engine\Domains\QueryPlans\RunningPlanCheck;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Settings\Contracts\Settings;
use Carbon\CarbonImmutable;
use Generator;
use Illuminate\Container\Attributes\Singleton;
use Illuminate\Container\Container;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Contracts\Queue\Job;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Log\LogManager;
use Illuminate\Queue\Events\JobExceptionOccurred;
use Illuminate\Queue\Events\JobProcessed;
use Illuminate\Queue\Events\JobProcessing;

/**
 * Writes for each request and queued job which queries it made, how long they took and from which lines of code they came,
 * while a user has that switched on. The values of a query are left out.
 */
#[Singleton]
final class QueryRecorder
{
    /**
     * The key of the switch that has the queries recorded.
     */
    public const string SWITCH = 'engine.records_queries';

    /**
     * For how many seconds a worker goes by what it last saw of the switch, as every request and job looks at it.
     */
    private const int SEEN_SECONDS = 5;

    /**
     * The record of each request or job that runs now, the innermost last; none for one that began with the switch off.
     *
     * @var list<Option<QueryRecord>>
     */
    private array $open = [];

    /**
     * Whether the queries of this process already reach the recorder.
     */
    private bool $isListening = false;

    /**
     * Whether the switch was on when it was last looked at.
     */
    private bool $isSwitchedOn = false;

    /**
     * Until when that counts; none before the first look.
     *
     * @var Option<CarbonImmutable>
     */
    private Option $seenUntil;

    public function __construct(
        private readonly Dispatcher $events,
        private readonly LogManager $logs,
        private readonly RunningPlanCheck $plans,
    ) {
        $this->seenUntil = new None();
    }

    /**
     * Records each queued job from its start to its end.
     */
    public function registerOn(Dispatcher $events): void
    {
        $events->listen(JobProcessing::class, fn (JobProcessing $event) => $this->start());
        $events->listen(JobProcessed::class, fn (JobProcessed $event) => $this->finishJob($event->job));
        $events->listen(JobExceptionOccurred::class, fn (JobExceptionOccurred $event) => $this->finishJob($event->job));
    }

    /**
     * Starts a record when the switch is on. One that is open goes on beside it, as a job may run inside a request.
     */
    public function start(): void
    {
        if (! $this->isOn()) {
            $this->open[] = new None();

            return;
        }

        $this->listen();

        $this->open[] = new Some(new QueryRecord());
    }

    /**
     * Whether the switch is on, as it was seen a few seconds ago at most.
     */
    private function isOn(): bool
    {
        $now = CarbonImmutable::now();

        if ($this->seenUntil->filter($now->isBefore(...))->isEmpty()) {
            $settings = Container::getInstance()->make(Settings::class);

            $this->isSwitchedOn = $settings->isOn(self::SWITCH);

            // Read here, where the settings are loaded anyway, so the look at query plans costs no query of its own.
            $this->plans->heed($settings->isOn(QueryLimit::SWITCH));

            $this->seenUntil = new Some($now->addSeconds(self::SEEN_SECONDS));
        }

        return $this->isSwitchedOn;
    }

    /**
     * Writes the newest record under the name, with what else is known of it.
     *
     * @param  string  $name
     * @param  array<string, int|string>  $details
     */
    public function finish(string $name, array $details = []): void
    {
        $newest = array_pop($this->open);

        if ($newest === null) {
            return;
        }

        foreach ($newest as $record) {
            $this->logs->channel('queries')->info($name, [...$details, ...$record->summary()]);
        }
    }

    /**
     * Writes the record of a job under the name of its class.
     */
    private function finishJob(Job $job): void
    {
        $this->finish($job->resolveName(), ['type' => 'job']);
    }

    /**
     * Has the queries and the loaded models reach the open records, from the first record of this process on.
     */
    private function listen(): void
    {
        if ($this->isListening) {
            return;
        }

        $this->isListening = true;

        $this->events->listen(QueryExecuted::class, function (QueryExecuted $query): void {
            foreach ($this->recording() as $record) {
                $record->addQuery($query);
            }
        });

        $this->events->listen('eloquent.retrieved: *', function (string $event): void {
            foreach ($this->recording() as $record) {
                $record->addModel(substr($event, strlen('eloquent.retrieved: ')));
            }
        });
    }

    /**
     * The records that are open now.
     *
     * @return Generator<int, QueryRecord>
     */
    private function recording(): Generator
    {
        foreach ($this->open as $open) {
            yield from $open;
        }
    }
}
