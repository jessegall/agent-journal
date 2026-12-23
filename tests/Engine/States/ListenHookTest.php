<?php

declare(strict_types=1);

namespace Tests\Engine\States;

use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use App\Engine\States\Models\ActorFrame;
use App\Engine\States\PreparedStates;
use Tests\Engine\Fixtures\BoxValidationState;
use Tests\Engine\Fixtures\StockBoxCommand;
use Tests\Engine\TestDomainTestCase;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\CountsDatabaseQueries;

#[CommandTest(ListenHookCommand::class)]
final class ListenHookTest extends TestDomainTestCase
{
    use CountsDatabaseQueries;

    public function test_the_first_hook_of_an_actor_puts_its_root_state_on_its_stack(): void
    {
        $actorId = $this->actor()->actorId();

        $response = $this->listen($actorId, 'SessionStart');

        $this->assertSame(HookDecision::Neutral, $response->decision);
        $this->assertSame(['boxes.root'], ActorFrame::query()->forActor($actorId)->get()->pluck('type')->all());
    }

    public function test_the_response_of_the_stack_is_given_back(): void
    {
        $actorId = $this->actor()->actorId();

        $this->listen($actorId, 'SessionStart');

        $this->dispatch(new StockBoxCommand('First'));
        $this->dispatch(new StockBoxCommand('Second'));

        $response = $this->listen($actorId, 'PreToolUse', 'Rm');

        $this->assertSame(HookDecision::Deny, $response->decision);
        $this->assertSame(BoxValidationState::refusalOf('Rm'), $response->reason->get());
    }

    public function test_a_state_put_on_the_stack_after_the_others_were_prepared_still_decides(): void
    {
        $actor = $this->actor();

        $this->listen($actor->actorId(), 'SessionStart');

        $this->app->make(PreparedStates::class)->prepareFor($actor);

        $this->dispatch(new StockBoxCommand('First'));
        $this->dispatch(new StockBoxCommand('Second'));

        $response = $this->listen($actor->actorId(), 'PreToolUse', 'Rm');

        $this->assertSame(HookDecision::Deny, $response->decision);
    }

    public function test_a_hook_no_state_yields_anything_for_reads_the_stack_once(): void
    {
        $actorId = $this->actor()->actorId();

        $this->listen($actorId, 'SessionStart');
        $this->dispatch(new StockBoxCommand('First'));
        $this->dispatch(new StockBoxCommand('Second'));

        $queries = $this->queriesOn('actor_frames', fn (): HookResponse => $this->listen($actorId, 'SubagentStop'));

        $this->assertCount(1, $queries);
        $this->assertStringStartsWith('select', $queries[0]);
    }

    public function test_a_hook_the_journal_does_not_know_gets_a_neutral_response(): void
    {
        $actorId = $this->actor()->actorId();

        $response = $this->listen($actorId, 'NoSuchHook');

        $this->assertSame(HookDecision::Neutral, $response->decision);
    }

    /**
     * The answer to a hook call of the actor.
     */
    private function listen(string $actorId, string $event, string $toolName = ''): HookResponse
    {
        $call = new HookCall(
            $event,
            [],
            ToolType::Other,
            toolName: new Some($toolName),
            shellCall: None::create(),
            toolSummary: None::create(),
        );

        return $this->dispatch(new ListenHookCommand($actorId, $call));
    }
}
