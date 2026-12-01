<?php

declare(strict_types=1);

namespace Tests\Routes\Agents;

use App\Agents\Commands\StartNewAgent\StartNewAgentCommand;
use App\Agents\Drivers\DefaultDrivers;
use App\Agents\Enums\AgentPlace;
use App\Http\Controllers\Agents\StartNewAgentController;
use App\Models\Agents\Agent;
use App\Models\Agents\AgentStartChoice;
use App\Projects\Values\NoProject;
use App\Support\ActorReference;
use App\Values\ProfileBase;
use Illuminate\Support\Str;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

/**
 * The owner starts a new agent, made with the driver and model it starts on.
 */
#[TestsRoute('POST', 'agents.start-new')]
final class StartNewPostTest extends GuardedRouteEntryTestCase
{
    public function test_two_new_agents_each_keep_their_choice_for_their_first_start(): void
    {
        $this->journal->owner()->idleAgent('Main', 'agent');

        foreach (['claude-opus-5-5', 'claude-sonnet-5-5'] as $model) {
            $this->journal->route('POST', 'agents.start-new', payload: [
                'driver' => DefaultDrivers::CLAUDE_CODE,
                'model' => $model,
            ])->assertRedirect()->assertInertiaFlash(StartNewAgentController::CREATED_AGENT);
        }

        $made = Agent::query()->where('profile_key', ProfileBase::agent()->key)->where('name', 'like', 'Agent %')
            ->orderBy('name')->get();

        $this->assertSame(['Agent 2', 'Agent 3'], $made->pluck('name')->all());
        $this->assertSame(
            ['claude-opus-5-5', 'claude-sonnet-5-5'],
            $made->map(fn (Agent $agent) => AgentStartChoice::findFor($agent->id)?->model)->all(),
        );
    }

    public function test_a_lost_reply_asked_again_answers_the_same_agent_and_a_changed_body_makes_none(): void
    {
        $this->journal->owner()->idleAgent('Main', 'agent');
        $body = [
            'driver' => DefaultDrivers::CLAUDE_CODE,
            'model' => 'claude-opus-5-5',
        ];
        $agents = fn () => Agent::query()->where('name', 'like', 'Agent %')->pluck('id')->all();

        // The page sends its request key as the Idempotency-Key header, the same on a repeat of the same post.
        $key = ['Idempotency-Key' => strtolower((string) Str::ulid())];

        $this->journal->route('POST', 'agents.start-new', payload: $body, headers: $key)->assertRedirect();
        $first = $agents();
        $this->journal->route('POST', 'agents.start-new', payload: $body, headers: $key)
            ->assertRedirect()
            ->assertInertiaFlash(StartNewAgentController::CREATED_AGENT, $first[0]);
        $this->journal->route('POST', 'agents.start-new', payload: [...$body, 'model' => 'claude-sonnet-5-5'], headers: $key);

        $this->assertSame([1, $first], [count($first), $agents()]);
    }

    public function test_a_place_the_owner_can_not_start_in_makes_no_agent_and_names_nothing_of_it(): void
    {
        $this->journal->owner()->idleAgent('Main', 'agent');
        $agents = Agent::query()->count();

        $this->journal->route('POST', 'agents.start-new', payload: [
            'driver' => DefaultDrivers::CLAUDE_CODE,
            'model' => 'claude-opus-5-5',
            'sourceType' => 'binding',
            'sourceId' => strtolower((string) Str::ulid()),
            'workspaceMode' => 'direct',
        ]);

        $this->assertSame($agents, Agent::query()->count());
    }

    public function test_an_unknown_source_type_does_not_validate(): void
    {
        $this->journal->owner();

        $this->journal->route('POST', 'agents.start-new', payload: [
            'driver' => DefaultDrivers::CLAUDE_CODE,
            'model' => 'default',
            'sourceType' => 'laptop',
            'sourceId' => strtolower((string) Str::ulid()),
            'workspaceMode' => 'direct',
        ])->assertSessionHasErrors('sourceType');
    }

    public function test_a_start_on_the_machine_sends_its_place_and_one_in_a_project_does_not_validate(): void
    {
        $journal = $this->journal->owner();
        $created = ActorReference::ofClass(Agent::class, strtolower((string) Str::ulid()));

        $this->assertReachedAndDispatchesItsCommands(RouteCall::as(Caller::User)
            ->payload(['driver' => DefaultDrivers::CLAUDE_CODE, 'model' => 'default', 'place' => 'machine'])
            ->reply(StartNewAgentCommand::class, $created)
            ->expects(StartNewAgentCommand::class, ['workspace' => new NoProject(), 'place' => AgentPlace::Machine]));

        $journal->route('POST', 'agents.start-new', payload: [
            'driver' => DefaultDrivers::CLAUDE_CODE,
            'model' => 'default',
            'place' => 'machine',
            'sourceType' => 'installation',
            'sourceId' => strtolower((string) Str::ulid()),
            'workspaceMode' => 'direct',
            'access' => 'writable',
        ])->assertSessionHasErrors('place');
    }

    public function test_a_title_or_first_message_without_an_effort_does_not_validate(): void
    {
        $this->journal->owner();

        $this->journal->route('POST', 'agents.start-new', payload: [
            'driver' => DefaultDrivers::CLAUDE_CODE,
            'model' => 'default',
            'title' => 'Fix the queue',
        ])->assertSessionHasErrors('effort');
    }

    public function test_a_title_over_120_characters_does_not_validate(): void
    {
        $this->journal->owner();

        $this->journal->route('POST', 'agents.start-new', payload: [
            'driver' => DefaultDrivers::CLAUDE_CODE,
            'model' => 'default',
            'effort' => 'medium',
            'title' => str_repeat('t', 121),
        ])->assertSessionHasErrors('title');
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner();
        $created = ActorReference::ofClass(Agent::class, strtolower((string) Str::ulid()));

        return RouteCall::as(Caller::User)
            ->payload([
                'driver' => DefaultDrivers::CLAUDE_CODE,
                'model' => 'default',
            ])
            ->reply(StartNewAgentCommand::class, $created)
            ->expects(StartNewAgentCommand::class, [
                'workspace' => new NoProject(),
                'driver' => DefaultDrivers::CLAUDE_CODE,
                'model' => 'default',
                'account' => null,
            ]);
    }
}
