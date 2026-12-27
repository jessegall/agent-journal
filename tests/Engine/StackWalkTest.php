<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use App\Engine\States\Commands\PushRootStates\PushRootStatesCommand;
use App\Engine\States\KnownFrameReader;
use App\Engine\States\Models\ActorFrame;
use App\Engine\States\StackWalk;
use Override;
use Tests\Engine\Fixtures\BoxPackingState;
use Tests\Engine\Fixtures\BoxTagState;
use Tests\Engine\Fixtures\BoxValidationState;
use Tests\Engine\Fixtures\StockBoxCommand;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;

#[TestSubject(StackWalk::class)]
final class StackWalkTest extends TestDomainTestCase
{
    private Actor $someone;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->someone = $this->actor();
    }

    public function test_the_first_hook_puts_the_root_of_the_actor_s_type_under_its_stack(): void
    {
        $this->listen('SessionStart');

        $this->assertSame(['boxes.root'], $this->stackTypes());
    }

    public function test_an_event_reaches_the_root_which_pushes_a_child(): void
    {
        $this->pushCollectionValidate();

        $this->assertSame(['boxes.check', 'boxes.root'], $this->stackTypes());
    }

    public function test_a_denying_frame_returns_with_its_reason_and_the_context_gathered(): void
    {
        $this->pushCollectionValidate();

        $response = $this->listen('PreToolUse', 'Rm');

        $this->assertSame(HookDecision::Deny, $response->decision);
        $this->assertSame(BoxValidationState::refusalOf('Rm'), $response->reason->get());
        $this->assertSame(BoxValidationState::toolUseText(1), $response->context->getOrElse(''));
    }

    public function test_a_behaviour_returns_on_its_state_s_frame(): void
    {
        $this->pushCollectionValidate();

        $response = $this->listen('Stop');

        $this->assertSame(HookDecision::Deny, $response->decision);
        $this->assertSame(BoxValidationState::STOP_REFUSAL, $response->reason->get());
    }

    public function test_a_state_below_one_that_allows_gets_the_call_too_but_does_not_refuse_it(): void
    {
        $this->pushCollectionValidate();

        $this->listen('UserPromptSubmit');

        $response = $this->listen('PreToolUse', 'Rm');

        $this->assertSame(HookDecision::Allow, $response->decision);
        $this->assertTrue($response->reason->isEmpty());
        $this->assertSame(BoxValidationState::toolUseText(1), $response->context->getOrElse(''));
        $this->assertSame(['boxes.note', 'boxes.check', 'boxes.root'], $this->stackTypes());
    }

    public function test_a_finished_state_goes_and_what_it_yields_is_sent_after_the_commit(): void
    {
        $this->pushCollectionValidate();

        $this->listen('PostToolUse');

        $this->assertSame(['boxes.root'], $this->stackTypes());
        $this->assertDatabaseHas('engine_boxes', ['label' => BoxValidationState::CHECKED_LABEL]);
    }

    #[WritesRecords('a stack of before the root state existed')]
    public function test_a_root_that_is_missing_goes_under_the_work_that_runs(): void
    {
        $this->pushCollectionValidate();

        ActorFrame::query()->forTypes(['boxes.root'])->delete();

        $this->dispatch(new PushRootStatesCommand($this->someone->actorId()));

        $this->assertSame(['boxes.check', 'boxes.root'], $this->stackTypes());
    }

    public function test_the_children_of_a_state_stand_above_it_in_the_order_it_yields_them(): void
    {
        $this->listen('SessionStart');

        $this->dispatch(new StockBoxCommand(BoxPackingState::LABEL));

        $this->assertSame(['boxes.check', 'boxes.note', 'boxes.packing', 'boxes.root'], $this->stackTypes());
    }

    #[WritesRecords('a state no domain that is on knows')]
    public function test_a_state_of_a_domain_that_is_off_is_passed_over_with_its_children_until_it_is_back(): void
    {
        $this->listen('SessionStart');

        $this->dispatch(new StockBoxCommand(BoxPackingState::LABEL));

        $stack = $this->stackTypes();

        ActorFrame::query()->forTypes(['boxes.packing'])->update(['type' => 'gone.packing']);

        $without = $this->listen('PreToolUse', 'Rm');

        $this->assertSame(HookDecision::Neutral, $without->decision);
        $this->assertSame(['boxes.check', 'boxes.note', 'gone.packing', 'boxes.root'], $this->stackTypes());

        ActorFrame::query()->forTypes(['gone.packing'])->update(['type' => 'boxes.packing']);

        $this->assertSame(HookDecision::Deny, $this->listen('PreToolUse', 'Rm')->decision);
        $this->assertSame($stack, $this->stackTypes());
    }

    public function test_a_keyed_child_pushed_again_hands_its_values_to_the_active_one_beside_its_parent(): void
    {
        $this->listen('SessionStart');

        $this->dispatch(new StockBoxCommand('tag:red'));
        $this->dispatch(new StockBoxCommand('tag:red'));
        $this->dispatch(new StockBoxCommand('tag:blue'));
        $this->dispatch(new StockBoxCommand(BoxPackingState::LABEL));

        $tags = ActorFrame::query()->forTypes(['boxes.tag'])->get()->mapWithKeys(self::stockedOf(...))->sortKeys()->all();

        $this->assertSame([
            'tag:blue' => 1,
            'tag:red' => 2,
        ], $tags);

        $this->assertSame(
            ['boxes.check', 'boxes.note', 'boxes.packing', 'boxes.tag', 'boxes.tag', 'boxes.root'],
            $this->walkedTypes(),
        );
    }

    public function test_a_child_started_with_a_hook_call_answers_that_call(): void
    {
        $this->listen('SessionStart');

        $this->dispatch(new StockBoxCommand('tag:red'));

        $response = $this->listen('PreToolUse', BoxTagState::NOTE_TOOL);

        $this->assertSame(HookDecision::Allow, $response->decision);
        $this->assertContains('boxes.note', $this->stackTypes());
    }

    public function test_an_effect_on_delivery_runs_only_when_its_answer_lets_the_call_through(): void
    {
        $this->listen('SessionStart');

        $this->dispatch(new StockBoxCommand('tag:red'));

        $this->listen('PreToolUse', BoxTagState::REFUSED_SHIP_TOOL);
        $this->listen('PreToolUse', BoxTagState::SHIP_TOOL);

        $tag = ActorFrame::query()->forTypes(['boxes.tag'])->get()->first();

        $this->assertSame(1, $tag->data['shipped']);
    }

    /**
     * @param  string  $event
     * @param  string  $toolName
     * @return HookResponse
     */
    private function listen(string $event, string $toolName = ''): HookResponse
    {
        $call = new HookCall(
            $event,
            [],
            ToolType::Other,
            toolName: new Some($toolName),
            shellCall: None::create(),
            toolSummary: None::create(),
        );

        return $this->dispatch(new ListenHookCommand($this->someone->actorId(), $call));
    }

    /**
     * @return void
     */
    private function pushCollectionValidate(): void
    {
        $this->listen('SessionStart');

        $this->dispatch(new StockBoxCommand('First'));
        $this->dispatch(new StockBoxCommand('Second'));
    }

    /**
     * @return list<string>
     */
    private function walkedTypes(): array
    {
        $frames = $this->app->make(KnownFrameReader::class)->framesOf($this->someone);

        return array_map(static fn (ActorFrame $frame): string => $frame->type, $frames);
    }

    /**
     * @param  ActorFrame  $frame
     * @return array<string, int>
     */
    private static function stockedOf(ActorFrame $frame): array
    {
        return [$frame->data['tag'] => $frame->data['stocked']];
    }

    /**
     * @return list<string>
     */
    private function stackTypes(): array
    {
        return array_map(
            static fn (ActorFrame $frame): string => $frame->type,
            ActorFrame::query()->forActor($this->someone->actorId())->topFirst()->get()->all(),
        );
    }
}
