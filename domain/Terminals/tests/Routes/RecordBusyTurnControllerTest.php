<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Routes;

use App\Drivers\Claude\ClaudeAccountProvider;
use Domain\Core\Agents\Events\BusyTurnMoved;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Terminals\Http\Controllers\RecordBusyTurnController;
use Domain\Terminals\Tests\Concerns\DispatchesLocalAgents;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(RecordBusyTurnController::class)]
final class RecordBusyTurnControllerTest extends EngineTestCase
{
    use DispatchesLocalAgents;
    use SeedsAccounts;

    public function test_a_turn_that_goes_on_with_another_model_is_told_and_the_choice_of_the_agent_stays(): void
    {
        $parent = $this->startedParent();
        $receipt = $this->dispatchedBy($parent, ['read'], new ClaudeAccountProvider(), 'haiku');
        $token = $this->startsOf($parent)[0]->token;

        $this->recordEvents();

        $this->withToken($token)
            ->post(route('terminals.busy_turn'), ['model' => 'haiku', 'next' => 'sonnet'])
            ->assertNoContent();

        $this->assertRaised(
            BusyTurnMoved::class,
            static fn (BusyTurnMoved $moved): bool => $moved->agentId === $receipt->agentId
                && $moved->busy->model === 'haiku'
                && $moved->next->model === 'sonnet',
        );

        $this->assertSame('haiku', Agent::query()->findOrFail($receipt->agentId)->model->key());
    }

    public function test_a_model_the_provider_does_not_have_is_refused(): void
    {
        $parent = $this->startedParent();

        $this->dispatchedBy($parent, ['read'], new ClaudeAccountProvider(), 'haiku');

        $token = $this->startsOf($parent)[0]->token;

        $this->recordEvents();

        $this->withExceptionHandling()
            ->withToken($token)
            ->postJson(route('terminals.busy_turn'), ['model' => 'haiku', 'next' => 'none-such'])
            ->assertUnprocessable();

        $this->assertRaisedTimes(BusyTurnMoved::class, 0);
    }
}
