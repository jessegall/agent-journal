<?php

declare(strict_types=1);

namespace Tests\Engine\States;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\States\Commands\PushRootStates\PushRootStatesCommand;
use App\Engine\States\PreparedStates;
use App\Engine\States\StateBuilder;
use Domain\Core\Agents\States\AgentsRootState;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Illuminate\Support\Facades\DB;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(PreparedStates::class)]
final class PreparedStatesTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_building_a_state_reads_nothing_so_one_built_early_cannot_hold_an_old_value(): void
    {
        $classes = $this->app->make(Journal::class)->states()->names();

        DB::enableQueryLog();

        foreach ($classes as $class) {
            $this->app->make($class);
        }

        $this->assertNotSame([], $classes);
        $this->assertSame([], DB::getQueryLog());
    }

    public function test_a_prepared_state_is_given_out_once_and_the_builder_uses_it(): void
    {
        $this->actor();

        $agent = $this->agentActor();
        $prepared = $this->app->make(PreparedStates::class);

        $this->dispatch(new PushRootStatesCommand($agent->actorId()));

        $prepared->prepareFor($agent);

        $this->assertTrue($prepared->take(AgentsRootState::class)->isDefined());
        $this->assertTrue($prepared->take(AgentsRootState::class)->isEmpty());

        $prepared->prepareFor($agent);

        $state = $this->app->make(StateBuilder::class)->build(AgentsRootState::class, [], $agent->actorId());

        $this->assertSame($agent->actorId(), $state->actorId);
        $this->assertTrue($prepared->take(AgentsRootState::class)->isEmpty());
    }

    public function test_the_states_nobody_used_are_let_go(): void
    {
        $this->actor();

        $agent = $this->agentActor();
        $prepared = $this->app->make(PreparedStates::class);

        $prepared->prepareFor($agent);
        $prepared->clear();

        $this->assertTrue($prepared->take(AgentsRootState::class)->isEmpty());
    }
}
