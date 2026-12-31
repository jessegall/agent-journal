<?php

declare(strict_types=1);

namespace Tests\Engine\Dispatching;

use App\Engine\Dispatching\Dispatchers;
use App\Engine\Dispatching\EngineIdentity;
use App\Engine\Dispatching\JournalEngine;
use App\Engine\Dispatching\RoundSignals;
use App\Engine\Dispatching\WaitingWork;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Exceptions;
use Override;
use RuntimeException;
use Tests\Engine\Fixtures\Dispatching\Dispatchers\WorkerDispatcher;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\Dispatching\EngineTrial;
use Tests\Support\EngineTestCase;
use Tests\Support\RunsEngineTrials;
use WeakReference;

#[TestSubject(JournalEngine::class)]
final class JournalEngineTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use RunsEngineTrials;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->freezeTime();
    }

    public function test_one_dispatcher_gets_one_offer_until_it_is_taken(): void
    {
        $this->engineTrial(entries: 1, during: function (EngineTrial $trial): void {
            $engine = $trial->startedEngine();
            $trial->give(1);

            $this->assertTrue($engine->turn());
            $this->assertFalse($engine->turn());
            $this->assertStatus(1, ['given' => 1, 'taken' => 0, 'outstanding' => 1]);

            $this->assertTrue($trial->take(1));

            $this->assertTrue($engine->turn());
            $this->assertStatus(1, ['given' => 2, 'taken' => 1, 'outstanding' => 2]);
        });
    }

    public function test_an_offer_is_taken_only_once(): void
    {
        $this->engineTrial(entries: 1, during: function (EngineTrial $trial): void {
            $engine = $trial->startedEngine();
            $trial->give(1);
            $engine->turn();

            $signal = $trial->signalOf(1);

            $this->assertTrue($trial->takeSignal($signal));
            $this->assertFalse($trial->takeSignal($signal));
        });
    }

    public function test_forty_dispatchers_each_get_one_offer(): void
    {
        $this->engineTrial(entries: 40, during: function (EngineTrial $trial): void {
            $engine = $trial->startedEngine();

            foreach (range(1, 40) as $number) {
                $trial->give($number);
            }

            $this->assertTrue($engine->turn());
            $this->assertTrue($engine->turn());
            $this->assertFalse($engine->turn());

            $this->assertSame(40, DB::table('dispatcher_statuses')->where('given', 1)->count());
        });
    }

    public function test_an_offer_nobody_takes_sets_the_dispatcher_aside_for_a_while(): void
    {
        $this->engineTrial(entries: 1, during: function (EngineTrial $trial): void {
            $engine = $trial->startedEngine();
            $trial->give(1);
            $engine->turn();

            $this->travel(11)->seconds();
            $engine->turn();

            $this->assertStatus(1, ['failures' => 1, 'last_failure' => 'receipt_missing']);
            $this->assertFalse($engine->turn());

            $this->travel(2)->seconds();

            $this->assertTrue($engine->turn());
            $this->assertStatus(1, ['given' => 2]);
        });
    }

    public function test_work_that_no_ring_told_of_is_found(): void
    {
        $this->engineTrial(entries: 1, during: function (EngineTrial $trial): void {
            $engine = $trial->startedEngine();
            $engine->turn();

            $trial->give(1);

            $this->assertTrue($engine->turn());
        });
    }

    public function test_a_dispatcher_that_breaks_is_reported_and_the_others_go_on(): void
    {
        Exceptions::fake();

        $this->engineTrial(entries: 1, during: function (): void {
            $dispatchers = $this->app->make(Dispatchers::class);
            $dispatchers->register(WorkerDispatcher::class, EngineTrial::keyOf(1));

            $signals = $this->app->make(RoundSignals::class)->of($dispatchers, new EngineIdentity('here', 'one'), [
                self::workOf('gone.dispatcher'),
                self::workOf(EngineTrial::keyOf(1)),
            ]);

            $this->assertCount(1, $signals);
            Exceptions::assertReported(RuntimeException::class);
        });
    }

    public function test_of_two_engines_only_the_newer_one_publishes(): void
    {
        $this->engineTrial(entries: 1, during: function (EngineTrial $trial): void {
            $older = $trial->startedEngine();
            $newer = $trial->startedEngine();
            $trial->give(1);

            $this->assertFalse($older->turn());
            $this->assertStatus(1, ['given' => 0]);
            $this->assertTrue($newer->turn());
        });
    }

    public function test_an_engine_that_wakes_after_another_took_over_in_its_round_publishes_nothing(): void
    {
        $this->engineTrial(entries: 1, during: function (EngineTrial $trial): void {
            $older = $trial->startedEngine();
            $trial->give(1);
            $isPaused = false;

            DB::listen(function (object $query) use ($trial, &$isPaused): void {
                if ($isPaused || ! str_contains($query->sql, 'left join lateral')) {
                    return;
                }

                $isPaused = true;

                $this->travel(16)->seconds();
                $trial->startedEngine()->turn();
            });

            $this->assertFalse($older->turn());
            $this->assertStatus(1, ['given' => 1, 'outstanding' => 1, 'last_offer' => 1, 'offer_generation' => 2]);
            $this->assertDatabaseHas('engine_owners', ['generation' => 2, 'round' => 1]);
        });
    }

    public function test_a_replaced_engine_takes_over_again_once_the_newer_one_stopped(): void
    {
        $this->engineTrial(entries: 1, during: function (EngineTrial $trial): void {
            $older = $trial->startedEngine();
            $newer = $trial->startedEngine();
            $older->turn();
            $older->turn();

            $newer->close();
            $trial->give(1);

            $this->assertTrue($older->turn());
            $this->assertTrue($older->turn());
            $this->assertStatus(1, ['given' => 1]);
        });
    }

    public function test_a_stop_in_the_middle_of_a_round_lets_the_round_end(): void
    {
        $this->engineTrial(entries: 1, during: function (EngineTrial $trial): void {
            $engine = $trial->engine();

            DB::listen(function (object $query) use ($trial, $engine): void {
                if (str_contains($query->sql, 'insert into engine_owners')) {
                    $trial->give(1);
                }

                if (str_contains($query->sql, 'left join lateral')) {
                    $engine->stop();
                }
            });

            $engine->run();

            $this->assertStatus(1, ['given' => 1]);
            $this->assertDatabaseHas('engine_owners', ['mode' => 'stopped']);
        });
    }

    public function test_an_idle_minute_costs_one_query_a_round(): void
    {
        $this->engineTrial(entries: 40, during: function (EngineTrial $trial): void {
            $engine = $trial->startedEngine();

            $queries = $this->questionsOf(function () use ($engine): void {
                foreach (range(1, 240) as $round) {
                    $this->travel(JournalEngine::IDLE_MILLISECONDS)->milliseconds();
                    $engine->turn();
                }
            });

            $this->assertCount(240, $queries);
        });
    }

    public function test_a_trial_that_fails_leaves_no_session_listener_or_row_behind(): void
    {
        $sessions = [];
        $failure = new RuntimeException('The test failed.');

        try {
            $this->engineTrial(entries: 1, during: static function (EngineTrial $trial) use (&$sessions, $failure): void {
                $trial->startedEngine();

                $sessions[] = WeakReference::create(DB::connection(EngineTrial::CONNECTION)->getPdo());

                throw $failure;
            });
        } catch (RuntimeException $caught) {
            $this->assertSame($failure, $caught);
        }

        $this->assertNull($sessions[0]->get());
        $this->assertArrayNotHasKey(EngineTrial::CONNECTION, DB::getConnections());
        $this->assertDatabaseEmpty('engine_owners');
        $this->assertDatabaseEmpty('dispatcher_statuses');
    }

    /**
     * @param  array<string, int|string>  $values
     */
    private function assertStatus(int $number, array $values): void
    {
        $this->assertDatabaseHas('dispatcher_statuses', ['key' => EngineTrial::keyOf($number), ...$values]);
    }

    private static function workOf(string $key): WaitingWork
    {
        return new WaitingWork(
            $key,
            1,
            0,
            1,
            true,
            true,
            false,
            false,
            1,
        );
    }
}
