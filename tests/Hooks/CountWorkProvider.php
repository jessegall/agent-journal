<?php

declare(strict_types=1);

namespace Tests\Hooks;

use Illuminate\Cache\Events\CacheHit;
use Illuminate\Cache\Events\CacheMissed;
use Illuminate\Cache\Events\KeyForgotten;
use Illuminate\Cache\Events\KeyWritten;
use Illuminate\Console\Events\CommandFinished;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Contracts\Redis\Factory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Http\Events\RequestHandled;
use Illuminate\Queue\Events\JobFailed;
use Illuminate\Queue\Events\JobProcessed;
use Illuminate\Queue\Events\JobProcessing;
use Illuminate\Queue\Events\JobQueued;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

/**
 * Adds up what the journal does while a recording plays: queries, records, the cache, jobs and answers. Only the copy of
 * the journal that start-journal.sh makes for a play has it, and it counts the same way in every version.
 */
final class CountWorkProvider extends ServiceProvider
{
    /**
     * Where the counts stand, by their name.
     */
    public const string KEY = 'play:work';

    /**
     * How long a program that never ends, such as a worker, keeps its counts to itself at most, in seconds.
     */
    private const float KEPT_SECONDS = 1.0;

    /**
     * What an id looks like, which has no place in the name of a count.
     */
    private const string ID = '/[0-9a-zA-Z]{26,}|\b\d+\b/';

    /**
     * The tables whose queries and records are counted by the code that asked, with a comma between them, which
     * start-journal.sh fills in; all counts the queries of every table, and none counts no code.
     */
    private const string ASKED_TABLES = 'none';

    /**
     * The files that ask for everybody, so whoever called them is meant.
     */
    private const array ASKING_FOR_OTHERS = ['app/Engine/Domains/', 'app/Engine/States/KnownFrameReader.php', 'app/Engine/States/StackMemory.php'];

    /**
     * What was counted since it was last written down, by its name.
     *
     * @var array<string, int>
     */
    private array $counts = [];

    /**
     * How many queries this request, job or command sent, by their table.
     *
     * @var array<string, int>
     */
    private array $queries = [];

    private float $writtenAt = 0.0;

    /**
     * Counts at each event of Laravel, and writes down at the end of each request, job and command.
     */
    public function boot(Dispatcher $events): void
    {
        $events->listen(QueryExecuted::class, $this->countQuery(...));
        $events->listen('eloquent.retrieved: *', $this->countLoaded(...));
        $events->listen('eloquent.saved: *', fn (string $event): int => $this->countModel('models written', $event));
        $events->listen(CacheHit::class, fn (CacheHit $hit): int => $this->countKey('cache hits', $hit->key));
        $events->listen(CacheMissed::class, fn (CacheMissed $miss): int => $this->countKey('cache misses', $miss->key));
        $events->listen(KeyWritten::class, fn (KeyWritten $kept): int => $this->countKey('cache writes', $kept->key));
        $events->listen(KeyForgotten::class, fn (KeyForgotten $gone): int => $this->countKey('cache clears', $gone->key));
        $events->listen(JobQueued::class, fn (): int => $this->add('jobs queued'));

        $events->listen(JobProcessing::class, function (): void {
            $this->queries = [];
        });

        $events->listen(JobProcessed::class, fn (JobProcessed $done) => $this->finish('job '.class_basename($done->job->resolveName())));
        $events->listen(JobFailed::class, fn (): int => $this->add('jobs failed'));
        $events->listen(CommandFinished::class, fn (CommandFinished $done) => $this->finish("command {$done->command}"));
        $events->listen(RequestHandled::class, $this->countAnswer(...));
    }

    private function countQuery(QueryExecuted $query): void
    {
        preg_match('/^\s*\(?(select|insert|update|delete)\b.*?(?:from|into|update)\s+"?(\w+)/is', $query->sql, $found);

        $kind = strtolower($found[1] ?? 'other');
        $table = $found[2] ?? substr((string) preg_replace('/\s+/', ' ', trim($query->sql)), 0, 40);

        $this->queries[$table] = ($this->queries[$table] ?? 0) + 1;

        $this->add('queries');
        $this->add("queries, {$kind}");
        $this->add("queries on {$table}");

        if (self::isAsked($table) || self::ASKED_TABLES === 'all') {
            $this->add("asked, {$kind} {$table}: ".self::askingCode());
        }

        if (microtime(true) - $this->writtenAt > self::KEPT_SECONDS) {
            $this->write();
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
            $this->add("read, {$table}: ".self::askingCode());
        }
    }

    /**
     * The last three places in the journal's own code that led to the query, the nearest first.
     */
    private static function askingCode(): string
    {
        $folder = dirname(__DIR__, 2).'/';
        $places = [];

        foreach (debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS) as $frame) {
            $path = Str::chopStart($frame['file'] ?? '', $folder);

            if (Str::startsWith($path, ['app/', 'domain/']) && ! Str::startsWith($path, self::ASKING_FOR_OTHERS)) {
                $places[] = Str::chopStart($path, ['app/Engine/', 'domain/Core/', 'domain/', 'app/']).':'.$frame['line'];
            }
        }

        return implode(' < ', array_slice($places, 0, 3));
    }

    private function countModel(string $what, string $event): int
    {
        $model = class_basename(substr($event, (int) strpos($event, ': ') + 2));

        $this->add("{$what}: {$model}");

        return $this->add($what);
    }

    private function countKey(string $what, string $key): int
    {
        $name = (string) preg_replace(self::ID, '#', $key);

        $this->add("{$what}: ".substr($name, 0, 60));

        return $this->add($what);
    }

    private function countAnswer(RequestHandled $handled): void
    {
        $path = preg_replace(self::ID, '#', $handled->request->path());
        $part = $handled->request->header('X-Inertia-Partial-Data');
        $name = $part === null ? "request {$path}" : "request {$path}, {$part}";

        $this->add('bytes answered', strlen((string) $handled->response->getContent()));
        $this->finish(substr($name, 0, 110));
    }

    /**
     * Counts one more of its kind with the queries it took, in all and of each table.
     */
    private function finish(string $kind): void
    {
        $this->add("{$kind}: times");
        $this->add("{$kind}: queries", array_sum($this->queries));

        foreach ($this->queries as $table => $count) {
            $this->add("in {$kind}: {$table}", $count);
        }

        $this->queries = [];

        $this->write();
    }

    private function add(string $name, int $count = 1): int
    {
        return $this->counts[$name] = ($this->counts[$name] ?? 0) + $count;
    }

    /**
     * Writes all counts down in one go.
     */
    private function write(): void
    {
        $counts = $this->counts;

        $this->counts = [];
        $this->writtenAt = microtime(true);

        $this->app->make(Factory::class)->connection()->pipeline(static function (object $redis) use ($counts): void {
            foreach ($counts as $name => $count) {
                $redis->hincrby(self::KEY, $name, $count);
            }
        });
    }
}
