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
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Http\Events\RequestHandled;
use Illuminate\Queue\Events\JobFailed;
use Illuminate\Queue\Events\JobProcessed;
use Illuminate\Queue\Events\JobProcessing;
use Illuminate\Queue\Events\JobQueued;
use Illuminate\Support\ServiceProvider;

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
     * What was counted since it was last written down, by its name.
     *
     * @var array<string, int>
     */
    private array $counts = [];

    private int $queries = 0;

    private float $writtenAt = 0.0;

    /**
     * Counts at each event of Laravel, and writes down at the end of each request, job and command.
     */
    public function boot(Dispatcher $events): void
    {
        $events->listen(QueryExecuted::class, $this->countQuery(...));
        $events->listen('eloquent.retrieved: *', fn (string $event): int => $this->countModel('models loaded', $event));
        $events->listen('eloquent.saved: *', fn (string $event): int => $this->countModel('models written', $event));
        $events->listen(CacheHit::class, fn (CacheHit $hit): int => $this->countKey('cache hits', $hit->key));
        $events->listen(CacheMissed::class, fn (CacheMissed $miss): int => $this->countKey('cache misses', $miss->key));
        $events->listen(KeyWritten::class, fn (KeyWritten $kept): int => $this->countKey('cache writes', $kept->key));
        $events->listen(KeyForgotten::class, fn (KeyForgotten $gone): int => $this->countKey('cache clears', $gone->key));
        $events->listen(JobQueued::class, fn (): int => $this->add('jobs queued'));

        $events->listen(JobProcessing::class, function (): void {
            $this->queries = 0;
        });

        $events->listen(JobProcessed::class, fn (JobProcessed $done) => $this->finish('job '.class_basename($done->job->resolveName())));
        $events->listen(JobFailed::class, fn (): int => $this->add('jobs failed'));
        $events->listen(CommandFinished::class, fn (CommandFinished $done) => $this->finish("command {$done->command}"));
        $events->listen(RequestHandled::class, $this->countAnswer(...));
    }

    private function countQuery(QueryExecuted $query): void
    {
        $this->queries++;

        preg_match('/^\s*\(?(select|insert|update|delete)\b.*?(?:from|into|update)\s+"?(\w+)/is', $query->sql, $found);

        $kind = strtolower($found[1] ?? 'other');
        $table = $found[2] ?? 'none';

        $this->add('queries');
        $this->add("queries, {$kind}");
        $this->add("queries on {$table}");

        if (microtime(true) - $this->writtenAt > self::KEPT_SECONDS) {
            $this->write();
        }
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
     * Counts one more of its kind with the queries it took.
     */
    private function finish(string $kind): void
    {
        $this->add("{$kind}: times");
        $this->add("{$kind}: queries", $this->queries);

        $this->queries = 0;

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
