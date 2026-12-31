<?php

declare(strict_types=1);

namespace Tests\Hooks;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Actors\Exceptions\ActorMissing;
use App\Engine\Actors\JournalActor;
use App\Engine\Bus\Command;
use App\Engine\Bus\CommandBus;
use App\Engine\Bus\Contracts;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\MessageRecorder;
use App\Engine\Bus\MessageCollector;
use App\Engine\Bus\MessagesSent;
use App\Engine\Data\JournalData;
use App\Engine\Domains\RequestContainerListener;
use App\Engine\Domains\SharedServices;
use App\Engine\Options\None;
use App\Engine\Recordings\Contracts\RecordedLines;
use App\Engine\Recordings\Data\RecordedMessageData;
use App\Engine\Recordings\Dto\Recording;
use App\Engine\Recordings\Enums\RecordedType;
use App\Engine\Recordings\RecordingInstaller;
use App\Engine\Records\Exceptions\RecordMissing;
use Carbon\CarbonImmutable;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\Queue\Factory;
use Illuminate\Database\Connection;
use Illuminate\Database\DatabaseManager;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\Events\ConnectionEstablished;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Queue\Worker;
use Illuminate\Queue\WorkerOptions;
use Illuminate\Support\Carbon;
use Illuminate\Support\Defer\DeferredCallbackCollection;
use PDO;
use ReflectionClass;
use Tests\Hooks\Counting\WorkCounts;
use Tests\Support\Journal\RecordedChains;
use Throwable;

/**
 * Takes the steps of a recording one after another through the bus, each as who took it, and counts what each asks of
 * the database.
 */
final class EventPlayer
{
    /**
     * The queues whose jobs run after each step, by their connection; turns of agents stay queued.
     */
    public const array QUEUES = [
        ['redis', 'default'],
        ['images', 'images'],
        ['long', 'long'],
        ['long', 'screens'],
        ['copies', 'copies'],
        ['checks', 'checks'],
        ['signins', 'signins'],
        ['files', 'files'],
    ];

    /**
     * How many jobs run after one step at most, so one that queues itself again does not play on for ever.
     */
    private const int MOST_JOBS = 500;

    private const int HEAVIEST = 20;

    private readonly StepLines $lines;

    /**
     * The new id by the recorded one, of what the played steps made.
     *
     * @var array<string, string>
     */
    private array $ids = [];

    /**
     * The queries and rows of the step that plays, by table.
     *
     * @var array{queries: array<string, int>, rows: array<string, int>}
     */
    private array $current = ['queries' => [], 'rows' => []];

    /**
     * What the steps of each class asked, by its name.
     *
     * @var array<string, array{times: int, queries: array<string, int>, rows: array<string, int>}>
     */
    private array $classes = [];

    /**
     * The steps that did not play, by how they ended and then by their class and the failure's.
     *
     * @var array<string, array<string, int>>
     */
    private array $failures = ['refused' => [], 'refusedAsRecorded' => [], 'gone' => [], 'unplayable' => []];

    /**
     * @param  Application  $app
     * @param  WorkCounts  $counts
     * @param  list<array{string, string}>  $queues
     */
    public function __construct(
        private readonly Application $app,
        private readonly WorkCounts $counts,
        private readonly array $queues = self::QUEUES,
    ) {
        $this->lines = new StepLines();
    }

    /**
     * Plays every step and gives what was asked of the database and which steps did not play.
     *
     * @return array<string, mixed>
     */
    public function play(EventRecording $recording): array
    {
        $this->record();
        $this->countDatabase();
        $this->countListeners();

        $steps = $recording->steps();

        $this->openRunsSince($recording->line($steps[0])->recordedAt);

        array_map(fn (int $place) => $this->playStep($recording, $place), $steps);

        return [
            'steps' => count($steps),
            'failures' => $this->failures,
            'heaviest' => [
                'queries' => $this->heaviestBy('queries'),
                'rows' => $this->heaviestBy('rows'),
            ],
        ];
    }

    /**
     * Has the runs that ended while the recording ran work again, and forgets the responses it gave: the dump was made
     * after the last step, and with those rows no process starts and no hook is decided.
     */
    private function openRunsSince(CarbonImmutable $began): void
    {
        $database = $this->app->make(DatabaseManager::class);

        $database->table('driver_runs')->where('is_ended', true)->where('updated_at', '>=', $began)
            ->update(['is_ended' => false]);

        $database->table('hook_receipts')->delete();
    }

    private function playStep(EventRecording $recording, int $place): void
    {
        $step = $recording->line($place);
        $class = class_basename($step->class);

        $this->lines->play($place);
        $this->current = ['queries' => [], 'rows' => []];

        Carbon::setTestNow($step->recordedAt);

        $this->app->make(SharedServices::class)->forget();

        try {
            $this->take($step);
        } catch (Throwable $failure) {
            $this->note($this->bucketOf($recording, $place, $failure), $class, $this->placeOf($failure));
        }

        $this->app->make(DeferredCallbackCollection::class)->invoke();
        $this->runJobs();
        $this->add($class);
        $this->learnIds($recording);
    }

    private function take(RecordedMessageData $step): void
    {
        $stored = $step->stored->getOrElse('');

        if ($stored === '') {
            $this->note('unplayable', class_basename($step->class), 'not stored');

            return;
        }

        $renamed = $this->ids === [] ? $stored : strtr($stored, $this->ids);
        $message = unserialize($renamed);

        if (! $message instanceof BusMessage) {
            $this->note('unplayable', class_basename($step->class), 'class gone');

            return;
        }

        $this->complete($message);

        $work = fn () => $this->send($message);

        foreach ($step->actorId as $actorId) {
            $current = $this->app->make(CurrentActor::class);

            JournalActor::hasId($actorId)
                ? $current->actingAsJournal($work)
                : $current->actingAs($this->ids[$actorId] ?? $actorId, $work);

            return;
        }

        $work();
    }

    /**
     * Gives a message, and every value of the journal in it, what an earlier version did not store yet: the default of
     * each field that is new, and what a message to send never stores.
     */
    private function complete(object $value): void
    {
        $class = new ReflectionClass($value);

        foreach ($class->getConstructor()?->getParameters() ?? [] as $parameter) {
            if ($parameter->isPromoted() && $parameter->isDefaultValueAvailable()) {
                $field = $class->getProperty($parameter->getName());

                if (! $field->isInitialized($value)) {
                    $field->setValue($value, $parameter->getDefaultValue());
                }
            }
        }

        if ($value instanceof CreateMessageData) {
            (function (): void {
                $this->uploads = new None();
            })->call($value);
        }

        $held = get_object_vars($value);

        array_walk_recursive($held, function (mixed $inner): void {
            if ($inner instanceof JournalData) {
                $this->complete($inner);
            }
        });
    }

    /**
     * Sends a command to the bus, or an event as the bus sends those of a command.
     */
    private function send(BusMessage $message): void
    {
        if ($message instanceof Command) {
            $this->app->make(Contracts\CommandBus::class)->dispatch($message);

            return;
        }

        $collector = $this->app->make(MessageCollector::class);

        $collector->open();
        $collector->collect($message);

        $bus = $this->app->make(CommandBus::class);

        array_map($bus->sendLeft(...), $collector->pullAll());

        $this->app->make(Dispatcher::class)->dispatch(new MessagesSent());
    }

    private function bucketOf(EventRecording $recording, int $place, Throwable $failure): string
    {
        if ($failure instanceof RecordMissing || $failure instanceof ModelNotFoundException) {
            return 'gone';
        }

        if ($failure instanceof ActorMissing) {
            return 'gone';
        }

        $chain = $recording->chainOf($place);
        $wasRefused = count($chain) === 2 && array_last($chain)->type === RecordedType::Refusal;

        return $wasRefused ? 'refusedAsRecorded' : 'refused';
    }

    /**
     * The failure by its class and where it was thrown, never by its message.
     */
    private function placeOf(Throwable $failure): string
    {
        return sprintf('%s at %s:%d', class_basename($failure), basename($failure->getFile()), $failure->getLine());
    }

    private function note(string $bucket, string $class, string $why): void
    {
        $name = "{$class}: {$why}";

        $this->failures[$bucket][$name] = ($this->failures[$bucket][$name] ?? 0) + 1;
    }

    /**
     * Runs the jobs that are due, as the workers would, those they queue too.
     */
    private function runJobs(): void
    {
        $queues = $this->app->make(Factory::class);
        $worker = $this->app->make('queue.worker');
        $options = new WorkerOptions(sleep: 0, maxTries: 1);
        $left = self::MOST_JOBS;

        do {
            $ran = 0;

            foreach ($this->queues as [$connection, $queue]) {
                while ($left > 0 && $job = $queues->connection($connection)->pop($queue)) {
                    $this->runJob($worker, $connection, $job, $options);

                    $ran++;
                    $left--;
                }
            }
        } while ($ran > 0 && $left > 0);
    }

    private function runJob(Worker $worker, string $connection, object $job, WorkerOptions $options): void
    {
        $this->app->make(SharedServices::class)->forget();

        try {
            $worker->process($connection, $job, $options);
        } catch (Throwable) {
            // The counting notes a job that failed by its class.
        }
    }

    /**
     * Has the journal record what leads to what from now on, so the ids of what a step makes are found.
     */
    private function record(): void
    {
        $this->app->instance(RecordedLines::class, $this->lines);

        $endless = CarbonImmutable::now()->addYears(100);

        $this->app->make(RecordingInstaller::class)->install(new Recording('play', $endless));

        // These took what recorded nothing when they were made.
        foreach ([MessageRecorder::class, MessageCollector::class, Contracts\CommandBus::class, CommandBus::class] as $made) {
            $this->app->forgetInstance($made);
        }
    }

    private function countDatabase(): void
    {
        $databases = $this->app->make(DatabaseManager::class);
        $events = $this->app->make(Dispatcher::class);

        array_map($this->countRows(...), $databases->getConnections());

        $events->listen(
            ConnectionEstablished::class,
            fn (ConnectionEstablished $made) => $this->countRows($made->connection),
        );

        $events->listen(QueryExecuted::class, function (QueryExecuted $query): void {
            $this->addTo('queries', WorkCounts::partsOf($query->sql)[1], 1);
        });
    }

    private function countRows(Connection $connection): void
    {
        $count = function (string $sql, int $rows): void {
            $table = WorkCounts::partsOf($sql)[1];

            $this->addTo('rows', $table, $rows);
            $this->counts->count('rows given back', $table, $rows);
        };

        $connection->getPdo()->setAttribute(PDO::ATTR_STATEMENT_CLASS, [CountingStatement::class, [$count]]);
    }

    private function addTo(string $kind, string $table, int $count): void
    {
        $this->current[$kind][$table] = ($this->current[$kind][$table] ?? 0) + $count;
    }

    private function countListeners(): void
    {
        $registered = $this->app->make(Dispatcher::class)->getRawListeners();
        $listeners = [];

        foreach (array_merge(...array_values($registered)) as $listener) {
            if (is_array($listener) && $listener[0] instanceof RequestContainerListener) {
                $listeners[$listener[0]->listener] = true;
            }
        }

        array_map($this->countListener(...), array_keys($listeners));
    }

    private function countListener(string $listener): void
    {
        $this->app->extend($listener, fn (object $made): CountedListener => new CountedListener($made, $this->counts));
    }

    private function add(string $class): void
    {
        $sum = $this->classes[$class] ?? ['times' => 0, 'queries' => [], 'rows' => []];

        $sum['times']++;

        foreach ($this->current as $kind => $tables) {
            foreach ($tables as $table => $count) {
                $sum[$kind][$table] = ($sum[$kind][$table] ?? 0) + $count;
            }
        }

        $this->classes[$class] = $sum;
    }

    /**
     * The classes of steps that asked the most of the kind, each with the table it asked most.
     *
     * @return list<array{class: string, times: int, queries: int, rows: int, table: string}>
     */
    private function heaviestBy(string $kind): array
    {
        $heaviest = [];

        foreach ($this->classes as $class => $sum) {
            arsort($sum[$kind]);

            $heaviest[] = [
                'class' => $class,
                'times' => $sum['times'],
                'queries' => array_sum($sum['queries']),
                'rows' => array_sum($sum['rows']),
                'table' => (string) array_key_first($sum[$kind]),
            ];
        }

        usort($heaviest, static fn (array $one, array $other): int => $other[$kind] <=> $one[$kind]
            ?: $one['class'] <=> $other['class']);

        return array_slice($heaviest, 0, self::HEAVIEST);
    }

    /**
     * Learns the new ids of what the steps made that got lines since the last one.
     */
    private function learnIds(EventRecording $recording): void
    {
        foreach ($this->lines->takeTouched() as $place => $played) {
            $recorded = RecordedChains::byStep($recording->chainOf($place));
            $number = $recording->line($place)->number;

            if (isset($recorded[$number])) {
                $now = RecordedChains::together(...RecordedChains::byStep($played));

                $this->ids += $recorded[$number]->idsIn($now);
            }
        }
    }
}
