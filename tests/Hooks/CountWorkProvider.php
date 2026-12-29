<?php

declare(strict_types=1);

namespace Tests\Hooks;

use App\Engine\Bus\Command;
use App\Engine\Bus\CommandBus;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Illuminate\Cache\Events\CacheHit;
use Illuminate\Cache\Events\CacheMissed;
use Illuminate\Cache\Events\KeyForgotten;
use Illuminate\Cache\Events\KeyWritten;
use Illuminate\Console\Events\CommandFinished;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Contracts\Redis\Factory;
use Illuminate\Database\Connection;
use Illuminate\Database\DatabaseManager;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Events\ConnectionEstablished;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Database\Events\TransactionBeginning;
use Illuminate\Foundation\Http\Events\RequestHandled;
use Illuminate\Queue\Events\JobFailed;
use Illuminate\Queue\Events\JobProcessed;
use Illuminate\Queue\Events\JobProcessing;
use Illuminate\Queue\Events\JobQueued;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use WeakMap;

/**
 * Adds up what the journal does while a recording plays: queries, records, the cache, jobs, answers and the commands that
 * are done again. Only the copy of the journal that start-journal.sh makes for a play has it, and it counts the same way in
 * every version.
 */
final class CountWorkProvider extends ServiceProvider
{
    /**
     * Where the counts stand, by their name.
     */
    public const string KEY = 'play:work';

    /**
     * Before the name of a command that was done again, and the statement on which the database refused it.
     */
    public const string DONE_AGAIN = 'done again: ';

    /**
     * The method of the bus that does a command in its transaction, once or more, as every version names it.
     */
    private const string RUNS_COMMAND = 'runInTransaction';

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
     * The commands whose transaction began before, for as long as they are there.
     *
     * @var WeakMap<Command<*>, true>
     */
    private WeakMap $begunCommands;

    /**
     * The statement that was sent and not answered yet, which is the refused one once a command is done again; none
     * between statements, as when the commit is refused.
     *
     * @var Option<string>
     */
    private Option $openStatement;

    /**
     * Counts at each event of Laravel, and writes down at the end of each request, job and command.
     */
    public function boot(Dispatcher $events, DatabaseManager $databases): void
    {
        $this->begunCommands = new WeakMap();
        $this->openStatement = new None();

        array_map($this->followStatements(...), $databases->getConnections());

        $events->listen(ConnectionEstablished::class, fn (ConnectionEstablished $made) => $this->followStatements($made->connection));
        $events->listen(TransactionBeginning::class, $this->countDoneAgain(...));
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

    /**
     * Keeps each statement of the connection from the moment it is sent until it is answered.
     */
    private function followStatements(Connection $connection): void
    {
        $connection->beforeExecuting(function (string $sql): void {
            $this->openStatement = new Some($sql);
        });
    }

    /**
     * Counts the command whose transaction begins once more, in all and with the statement it was refused on.
     */
    private function countDoneAgain(TransactionBeginning $begun): void
    {
        $isOfBus = $begun->connectionName === $this->app->make(DatabaseManager::class)->getDefaultConnection();

        if (! $isOfBus || $begun->connection->transactionLevel() > 1) {
            return;
        }

        $refused = $this->openStatement->map(static fn (string $sql): string => implode(' ', self::partsOf($sql)));

        $this->openStatement = new None();

        foreach (self::runningCommand() as $command) {
            if (isset($this->begunCommands[$command])) {
                $name = class_basename($command);

                $this->add('commands the bus did again');
                $this->add(self::DONE_AGAIN.$name);
                $this->add(self::DONE_AGAIN."{$name}, at {$refused->getOrElse('the commit')}");
            }

            $this->begunCommands[$command] = true;
        }
    }

    /**
     * The command whose transaction this is; none for a transaction outside the bus.
     *
     * @return Option<Command<*>>
     */
    private static function runningCommand(): Option
    {
        foreach (debug_backtrace(0) as $frame) {
            if (($frame['class'] ?? '') === CommandBus::class && $frame['function'] === self::RUNS_COMMAND) {
                return new Some($frame['args'][0]);
            }
        }

        return new None();
    }

    /**
     * What a statement does and on which table, or how it begins when it names none.
     *
     * @return array{string, string}
     */
    private static function partsOf(string $sql): array
    {
        preg_match('/^\s*\(?(?|(update)|(select|insert|delete)\b.*?(?:from|into))\s+"?(\w+)/is', $sql, $found);

        return [
            strtolower($found[1] ?? 'other'),
            $found[2] ?? substr((string) preg_replace('/\s+/', ' ', trim($sql)), 0, 40),
        ];
    }

    private function countQuery(QueryExecuted $query): void
    {
        $this->openStatement = new None();

        [$kind, $table] = self::partsOf($query->sql);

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
