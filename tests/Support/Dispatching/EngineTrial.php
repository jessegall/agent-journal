<?php

declare(strict_types=1);

namespace Tests\Support\Dispatching;

use App\Engine\Dispatching\JournalEngine;
use App\Engine\Dispatching\Offers;
use App\Engine\Dispatching\Signal;
use App\Engine\Dispatching\WaitingWork;
use App\Engine\Dispatching\WaitingWorkWriter;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\DB;
use Tests\Engine\Fixtures\Dispatching\Dispatchers\WorkerDispatcher;
use Tests\Support\Attributes\WritesRecords;

/**
 * Engines on a session of their own with numbered dispatchers, made only by RunsEngineTrials and closed by it.
 */
final class EngineTrial
{
    public const string CONNECTION = 'engine_trial';

    /**
     * @var list<JournalEngine>
     */
    private array $engines = [];

    private function __construct(private readonly Application $app, private readonly int $entries)
    {
        $default = $app['config']->get('database.default');
        $settings = $app['config']->get("database.connections.{$default}");

        $app['config']->set('database.connections.'.self::CONNECTION, [
            ...$settings,
            'application_name' => self::CONNECTION,
        ]);
        $app['config']->set('journal.engine.connection', self::CONNECTION);
    }

    /**
     * An engine with the trial's dispatchers that has not started.
     */
    public function engine(): JournalEngine
    {
        $engine = $this->app->make(JournalEngine::class);

        foreach (range(1, $this->entries) as $number) {
            $engine->registerDispatcher(WorkerDispatcher::class, self::keyOf($number));
        }

        $this->engines[] = $engine;

        return $engine;
    }

    /**
     * An engine that has the right to publish.
     */
    public function startedEngine(): JournalEngine
    {
        $engine = $this->engine();

        $engine->start();

        return $engine;
    }

    /**
     * Gives the dispatcher a receiver with room and work to do.
     */
    public function give(int $number): void
    {
        $key = self::keyOf($number);

        $this->app->make(Offers::class)->announce($key, 1);
        $this->app->make(WaitingWorkWriter::class)->arrived($key);
    }

    /**
     * Takes the open offer of the dispatcher.
     */
    public function take(int $number): bool
    {
        return $this->takeSignal($this->signalOf($number));
    }

    /**
     * Takes the offer of the signal, as its receiver does.
     */
    public function takeSignal(Signal $signal): bool
    {
        return $this->app->make(Offers::class)->take($signal);
    }

    /**
     * The open offer of the dispatcher, as its receiver got it.
     */
    public function signalOf(int $number): Signal
    {
        $key = self::keyOf($number);
        $status = DB::table('dispatcher_statuses')->where('key', $key)->first();

        return new Signal(new WaitingWork(
            key: $key,
            generation: (int) $status->offer_generation,
            revision: (int) $status->revision,
            offer: (int) $status->outstanding,
            isEnabled: true,
            isDue: true,
            isForPerson: false,
            hasOutstandingOffer: false,
            places: 1,
        ));
    }

    public static function keyOf(int $number): string
    {
        return sprintf('dispatching.worker%02d', $number);
    }

    /**
     * Ends every engine and its session, and takes away the rows they committed.
     */
    #[WritesRecords('the rows a trial committed, which no rollback takes away')]
    public function close(): void
    {
        foreach ($this->engines as $engine) {
            $engine->close();
        }

        $this->engines = [];

        DB::purge(self::CONNECTION);
        DB::table('dispatcher_statuses')->delete();
        DB::table('engine_owners')->delete();
    }
}
