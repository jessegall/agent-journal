<?php

declare(strict_types=1);

namespace App\Providers;

use App\Mcp\Concerns\Linkable;
use App\Providers\Exceptions\ReadPolicyMissing;
use App\Records\Contracts\ReadableModel;
use App\Support\Reads\Contracts\ReadLog as ReadLogContract;
use App\Support\Reads\Contracts\ReadMeter as ReadMeterContract;
use App\Support\Reads\ReadLog;
use App\Support\Reads\ReadMeter;
use App\Support\Reads\ReadSettings;
use App\Support\Reads\SelfMeasuredCommands;
use App\Support\Reflection\Reflector;
use Illuminate\Console\Events\CommandFinished;
use Illuminate\Console\Events\CommandStarting;
use Illuminate\Container\Container;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Database\Connection;
use Illuminate\Database\DatabaseManager;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Events\ConnectionEstablished;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Queue\Events\JobFailed;
use Illuminate\Queue\Events\JobProcessed;
use Illuminate\Queue\Events\JobProcessing;
use Illuminate\Support\ServiceProvider;
use WeakMap;

/**
 * Counts every query on every connection, the open one and each opened later, into the read meter of the request,
 * job or command running it. The meter is resolved at each call, never captured. A command that measures its own units
 * of work, such as engine:tick, keeps no measurement of its own open.
 */
final class ReadsServiceProvider extends ServiceProvider
{
    /**
     * The connections already counted: Laravel announces a reconnected connection as established again.
     *
     * @var WeakMap<Connection, true>|null
     */
    private WeakMap|null $countedConnections = null;

    public function register(): void
    {
        $this->app->bind(ReadLogContract::class, ReadLog::class);
        $this->app->scoped(ReadMeter::class);
        $this->app->alias(ReadMeter::class, ReadMeterContract::class);
        $this->app->singleton(SelfMeasuredCommands::class);
    }

    public function boot(
        DatabaseManager $databases,
        Dispatcher $events,
        ReadSettings $settings,
        SelfMeasuredCommands $selfMeasured,
    ): void {
        $settings->assertValid();

        $this->app->booted(static function (): void {
            foreach (Relation::morphMap() as $linkType => $model) {
                $isLinkable = in_array(Linkable::class, class_uses_recursive($model), true);

                if ($isLinkable && ! Reflector::factory()->isSubclassOf($model, ReadableModel::class)) {
                    throw ReadPolicyMissing::for($model, $linkType);
                }
            }
        });

        $this->listenForQueryActivity($databases, $events);

        $this->listenForCommandReads($events, $selfMeasured);

        $this->listenForJobReads($events);

        $events->listen(
            'eloquent.retrieved: *',
            static fn (
                string $event,
                array $models,
            ) => ReadMeter::ofCurrentScope()->recordModel($models[0]::class),
        );
    }

    private static function endEntry(string $label): void
    {
        Container::getInstance()->make(ReadLog::class)->record($label, ReadMeter::ofCurrentScope()->end());
    }

    private function countQueriesOn(Connection $connection): void
    {
        $this->countedConnections ??= new WeakMap();

        if (isset($this->countedConnections[$connection])) {
            return;
        }

        $this->countedConnections[$connection] = true;

        $connection->beforeExecuting(self::recordQuery(...));
    }

    /**
     * @param  array<mixed>  $bindings
     */
    private static function recordQuery(string $query, array $bindings, Connection $on): void
    {
        $isWrite = ! self::doesOnlyRead($query);

        ReadMeter::ofCurrentScope()->recordQuery((string) $on->getName(), $isWrite);
    }

    /**
     * A statement that only reads: a select, or a with that ends in one.
     */
    private static function doesOnlyRead(string $query): bool
    {
        return preg_match(
            '/^\\s*(select|with|show|explain)\\b/i',
            $query,
        ) === 1 && preg_match('/\\b(insert|update|delete)\\b/i', $query) !== 1;
    }

    /**
     * Ends the read log entry of a finished artisan command, unless the command measures its own reads.
     */
    private static function endCommandEntry(SelfMeasuredCommands $selfMeasured, CommandFinished $finished): void
    {
        if ($selfMeasured->has($finished->command)) {
            return;
        }

        self::endEntry("artisan {$finished->command}");
    }

    private function listenForQueryActivity(DatabaseManager $databases, Dispatcher $events): void
    {
        foreach ($databases->getConnections() as $connection) {
            $this->countQueriesOn($connection);
        }

        $events->listen(
            ConnectionEstablished::class,
            fn (ConnectionEstablished $event) => $this->countQueriesOn($event->connection),
        );

        $events->listen(
            QueryExecuted::class,
            static fn () => ReadMeter::ofCurrentScope()->recordCompletedQuery(),
        );
    }

    private function listenForCommandReads(Dispatcher $events, SelfMeasuredCommands $selfMeasured): void
    {
        $events->listen(
            CommandStarting::class,
            static fn (
                CommandStarting $starting,
            ) => $selfMeasured->has($starting->command) ? null : ReadMeter::ofCurrentScope()->begin(),
        );

        $events->listen(
            CommandFinished::class,
            static fn (CommandFinished $finished) => self::endCommandEntry($selfMeasured, $finished),
        );
    }

    private function listenForJobReads(Dispatcher $events): void
    {
        $events->listen(JobProcessing::class, static fn () => ReadMeter::ofCurrentScope()->begin());

        $events->listen(
            JobProcessed::class,
            static fn (JobProcessed $read) => self::endEntry("job {$read->job->resolveName()}"),
        );

        $events->listen(
            JobFailed::class,
            static fn (JobFailed $failed) => self::endEntry("job {$failed->job->resolveName()}"),
        );
    }
}
