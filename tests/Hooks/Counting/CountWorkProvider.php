<?php

declare(strict_types=1);

namespace Tests\Hooks\Counting;

use App\Engine\Bus\Middleware\BindAuthenticatedActorMiddleware;
use App\Engine\Files\JournalFilesystem;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use Illuminate\Cache\Events\CacheEvent;
use Illuminate\Cache\Events\CacheHit;
use Illuminate\Cache\Events\CacheMissed;
use Illuminate\Cache\Events\KeyForgotten;
use Illuminate\Cache\Events\KeyWritten;
use Illuminate\Console\Events\CommandFinished;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\Redis\Factory;
use Illuminate\Database\DatabaseManager;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Filesystem\FilesystemManager;
use Illuminate\Foundation\Http\Events\RequestHandled;
use Illuminate\Http\Client\Events\RequestSending;
use Illuminate\Http\Request;
use Illuminate\Queue\Events\JobExceptionOccurred;
use Illuminate\Queue\Events\JobProcessed;
use Illuminate\Queue\Events\JobProcessing;
use Illuminate\Queue\Events\JobQueued;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Laravel\Octane\Events\RequestReceived;
use Laravel\Octane\Events\RequestTerminated;
use Override;
use Psr\Http\Message\RequestInterface;

/**
 * Adds up what the journal does while a recording plays: queries, records, files, the cache, commands, jobs, broadcasts,
 * requests, answers and the commands that are done again. Only the copy of the journal that start-journal.sh makes for a play has it, and it counts the same
 * way in every version.
 */
final class CountWorkProvider extends ServiceProvider
{
    /**
     * The environment variable of the program that plays, whose own work counts for nothing.
     */
    public const string PLAYER = 'PLAYS_A_RECORDING';

    /**
     * How long a program that never ends, such as a worker, keeps its counts to itself at most, in seconds.
     */
    private const float KEPT_SECONDS = 1.0;

    /**
     * The tables whose queries and records are counted by the code that asked, with a comma between them, which
     * start-journal.sh fills in; all counts the queries of every table, and none counts no code.
     */
    private const string ASKED_TABLES = 'none';

    /**
     * The files that ask for everybody, so whoever called them is meant.
     */
    private const array ASKING_FOR_OTHERS = [
        'app/Engine/Domains/',
        'app/Engine/States/KnownFrameReader.php',
        'app/Engine/States/StackMemory.php',
    ];

    /**
     * The address the played driver asks for when a hook failed in its container.
     */
    private const string FAILED_HOOK = 'played/hook-failed/';

    /**
     * The address the played driver asks for at the end of its work, once for each event: the event, how many hooks it
     * sent and how many programs they started.
     */
    private const string HOOK_PROGRAMS = 'played/hook-programs/';

    /**
     * How an answer of a tool says that it is an error.
     */
    private const string ERROR_ANSWER = '/"isError":true|"error":\{"code"/';

    private readonly WorkCounts $counts;

    private float $writtenAt = 0.0;

    public function __construct(Application $app)
    {
        parent::__construct($app);

        $this->counts = new WorkCounts();
    }

    /**
     * Puts what counts in the place of the files, the disks and the first step of each command.
     */
    #[Override]
    public function register(): void
    {
        if (getenv(self::PLAYER) !== false) {
            return;
        }

        $files = new FileCounter($this->counts, $this->app->basePath());

        $this->app->bind(JournalFilesystem::class, static fn (): JournalFilesystem => new CountedFiles($files));
        $this->app->extend('files', static fn (): JournalFilesystem => new CountedFiles($files));

        $this->app->extend(
            'filesystem',
            static fn (FilesystemManager $disks, Application $app): FilesystemManager => new CountedDisks($app, $files),
        );

        $this->app->extend(
            BindAuthenticatedActorMiddleware::class,
            fn (BindAuthenticatedActorMiddleware $first): CommandCounter => new CommandCounter(
                $first,
                $this->counts,
                $this->writeDown(...),
            ),
        );
    }

    /**
     * Counts at each event of Laravel, and writes down at the end of each request, job and command.
     */
    public function boot(Dispatcher $events, Repository $config, DatabaseManager $databases): void
    {
        if (getenv(self::PLAYER) !== false) {
            return;
        }

        new DoneAgainCounter($this->counts, $databases)->follow($events);

        $this->countRecords($events);
        $this->countCache($events);
        $this->countJobs($events);
        $this->countRequests($events);
        $this->countBroadcasts($config);

        $events->listen(['App\\*', 'Domain\\*'], $this->countEvent(...));
        $events->listen(RequestSending::class, $this->countSent(...));
    }

    private function countEvent(string $event): void
    {
        $this->counts->count('events', class_basename($event));
    }

    /**
     * Counts a request to another program, such as Docker, by its address.
     */
    private function countSent(RequestSending $sent): void
    {
        $address = Str::before($sent->request->url(), '?');

        $this->counts->count('requests sent out', WorkCounts::nameOf("{$sent->request->method()} {$address}"));
    }

    private function countRecords(Dispatcher $events): void
    {
        $events->listen(QueryExecuted::class, $this->countQuery(...));
        $events->listen('eloquent.retrieved: *', $this->countLoaded(...));
        $events->listen('eloquent.saved: *', $this->countSaved(...));
        $events->listen('eloquent.deleted: *', $this->countModel('models deleted', ...));
    }

    private function countCache(Dispatcher $events): void
    {
        $events->listen(CacheHit::class, $this->countKey('cache hits', ?));
        $events->listen(CacheMissed::class, $this->countKey('cache misses', ?));
        $events->listen(KeyWritten::class, $this->countKey('cache writes', ?));
        $events->listen(KeyForgotten::class, $this->countKey('cache clears', ?));
    }

    private function countKey(string $kind, CacheEvent $event): void
    {
        $this->counts->count($kind, WorkCounts::nameOf($event->key));
    }

    /**
     * Counts the jobs that are queued, and what each job and each command of the console takes.
     */
    private function countJobs(Dispatcher $events): void
    {
        $events->listen(JobQueued::class, function (JobQueued $queued): void {
            $name = is_object($queued->job) ? $queued->job::class : (string) $queued->job;

            $this->counts->count('jobs queued', class_basename($name));
        });

        $events->listen(JobProcessing::class, fn () => $this->counts->begin());
        $events->listen(JobProcessed::class, fn (JobProcessed $done) => $this->finish("job {$this->jobOf($done)}"));

        $events->listen(JobExceptionOccurred::class, function (JobExceptionOccurred $failed): void {
            $this->counts->count('jobs that failed', $this->jobOf($failed));
            $this->finish("job {$this->jobOf($failed)}");
        });

        // A worker is a command that never ends, so what it does counts for its jobs and not for itself.
        $events->listen(CommandFinished::class, function (CommandFinished $done): void {
            $this->counts->count('console commands', (string) $done->command);
            $this->writeDown();
        });
    }

    private function jobOf(JobProcessed|JobExceptionOccurred $event): string
    {
        return class_basename($event->job->resolveName());
    }

    /**
     * Counts what each request takes until its answer, and what is still done for it afterwards.
     */
    private function countRequests(Dispatcher $events): void
    {
        $events->listen(RequestReceived::class, function (): void {
            $this->counts->beginAnew();
            $this->counts->begin();
        });

        $events->listen(RequestHandled::class, function (RequestHandled $handled): void {
            if (str_starts_with($handled->request->path(), self::HOOK_PROGRAMS)) {
                $this->countPrograms(Str::after($handled->request->path(), self::HOOK_PROGRAMS));

                return;
            }

            $name = self::requestOf($handled->request);

            $this->counts->count('requests answered', $name);
            $this->counts->count('bytes of answers', $name, strlen((string) $handled->response->getContent()));
            $this->countErrors($handled, $name);
            $this->finish($name);
            $this->counts->begin();
        });

        $events->listen(RequestTerminated::class, fn () => $this->finish('after an answer'));
    }

    /**
     * Counts the programs the hooks of a played agent started in its container. The request itself is none of the
     * journal's work.
     */
    private function countPrograms(string $counted): void
    {
        [$event, $hooks, $programs] = [...explode('/', $counted), '0', '0'];

        $this->counts->addCosts("hook {$event}", (int) $hooks, HeldCounts::PROGRAMS, (int) $programs);
        $this->writeDown();
    }

    /**
     * Counts a tool that answered with an error, and a hook that the container of a played agent says it could not send.
     */
    private function countErrors(RequestHandled $handled, string $name): void
    {
        $path = $handled->request->path();

        if (str_starts_with($path, self::FAILED_HOOK)) {
            $this->counts->count(HeldCounts::HOOK_ERRORS, Str::after($path, self::FAILED_HOOK));
        }

        $isError = $handled->response->getStatusCode() >= 400
            || preg_match(self::ERROR_ANSWER, (string) $handled->response->getContent()) === 1;

        if ($isError && str_starts_with($name, 'tool ')) {
            $this->counts->count(HeldCounts::TOOL_ERRORS, $name);
        }
    }

    /**
     * What was asked: a tool, a page with the values it loads again, or an address.
     */
    private static function requestOf(Request $request): string
    {
        $tool = $request->header('Mcp-Name') ?? $request->header('Mcp-Method');

        if ($tool !== null) {
            return "tool {$tool}";
        }

        $values = $request->header('X-Inertia-Partial-Data');
        $path = $values === null ? $request->path() : "{$request->path()}, {$values}";
        $kind = $request->header('X-Inertia') === null ? $request->method() : 'page';

        return WorkCounts::nameOf("{$kind} {$path}");
    }

    /**
     * Counts what is sent to the open pages, at the last step before it leaves.
     */
    private function countBroadcasts(Repository $config): void
    {
        $steps = HandlerStack::create();

        $steps->push(Middleware::mapRequest(function (RequestInterface $request): RequestInterface {
            $text = (string) $request->getBody();

            $request->getBody()->rewind();

            $sent = json_decode($text, true) ?? [];

            foreach ($sent['batch'] ?? [$sent] as $broadcast) {
                $name = class_basename((string) ($broadcast['name'] ?? 'unnamed'));

                $this->counts->count('broadcasts', $name);
                $this->counts->count('bytes of broadcasts', $name, strlen((string) json_encode($broadcast)));
            }

            return $request;
        }));

        $config->set('broadcasting.connections.reverb.client_options.handler', $steps);
    }

    private function countQuery(QueryExecuted $query): void
    {
        [$kind, $table] = WorkCounts::partsOf($query->sql);

        $this->counts->count('queries', $table);
        $this->counts->sort('queries by kind', $kind);

        if (self::isAsked($table) || self::ASKED_TABLES === 'all') {
            $this->counts->sort('queries by the code that asked', "{$kind} {$table}: ".self::askingCode());
        }

        if (microtime(true) - $this->writtenAt > self::KEPT_SECONDS) {
            $this->writeDown();
        }
    }

    private static function isAsked(string $table): bool
    {
        return in_array($table, explode(',', self::ASKED_TABLES), true);
    }

    /**
     * Counts the record that was read, with the code that asked for it when its table is one of those.
     *
     * @param  string  $event
     * @param  array{Model}  $payload
     */
    private function countLoaded(string $event, array $payload): void
    {
        $this->countModel('models loaded', $event);

        $table = $payload[0]->getTable();

        if (self::isAsked($table)) {
            $this->counts->sort('records by the code that asked', "{$table}: ".self::askingCode());
        }
    }

    /**
     * The last three places in the journal's own code that led to the query, the nearest first.
     */
    private static function askingCode(): string
    {
        $folder = dirname(__DIR__, 3).'/';
        $places = [];

        foreach (debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS) as $frame) {
            $path = Str::chopStart($frame['file'] ?? '', $folder);

            if (Str::startsWith($path, ['app/', 'domain/']) && ! Str::startsWith($path, self::ASKING_FOR_OTHERS)) {
                $places[] = Str::chopStart($path, ['app/Engine/', 'domain/Core/', 'domain/', 'app/']).':'.$frame['line'];
            }
        }

        return implode(' < ', array_slice($places, 0, 3));
    }

    /**
     * Counts a record that was saved with a change; a save without one sends nothing to the database.
     *
     * @param  string  $event
     * @param  array{Model}  $payload
     */
    private function countSaved(string $event, array $payload): void
    {
        if ($payload[0]->isDirty()) {
            $this->countModel('models written', $event);
        }
    }

    /**
     * Counts the model that an event of Eloquent names.
     *
     * @param  string  $kind
     * @param  string  $event
     * @param  array<array-key, mixed>  $payload
     */
    private function countModel(string $kind, string $event, array $payload = []): void
    {
        $this->counts->count($kind, class_basename(Str::after($event, ': ')));
    }

    private function finish(string $name): void
    {
        $this->counts->finish($name);

        $this->writeDown();
    }

    /**
     * Where the counts are added up, for a player that counts what only it can see.
     */
    public function counts(): WorkCounts
    {
        return $this->counts;
    }

    /**
     * Writes all counts down in one go.
     */
    public function writeDown(): void
    {
        $counts = $this->counts->take();

        $this->writtenAt = microtime(true);

        if ($counts === []) {
            return;
        }

        $this->app->make(Factory::class)->connection()->pipeline(static function (object $redis) use ($counts): void {
            foreach ($counts as $field => $count) {
                $redis->hincrby(WorkCounts::KEY, $field, $count);
            }
        });
    }
}
