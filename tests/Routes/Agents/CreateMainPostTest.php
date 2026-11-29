<?php

declare(strict_types=1);

namespace Tests\Routes\Agents;

use App\Agents\Commands\CreateMainAgent\CreateMainAgentCommand;
use App\Agents\Drivers\DefaultDrivers;
use App\Http\Controllers\Agents\CreateMainAgentController;
use App\Models\Agents\Agent;
use App\Models\Agents\AgentStartChoice;
use App\Support\ActorReference;
use App\Values\ProfileBase;
use Illuminate\Support\Str;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;
use Tests\Support\TestProjects;

/**
 * The owner opens a new chat: another main agent, made with the driver and model its first message starts it on.
 */
#[TestsRoute('POST', 'agents.create-main')]
final class CreateMainPostTest extends GuardedRouteEntryTestCase
{
    public function test_two_new_chats_make_two_main_agents_each_keeping_its_choice_for_its_first_start(): void
    {
        $this->journal->owner()->idleAgent('Main', 'main-agent');

        foreach (['claude-opus-5-5', 'claude-sonnet-5-5'] as $model) {
            $this->journal->route('POST', 'agents.create-main', payload: [
                'requestId' => strtolower((string) Str::ulid()),
                'driver' => DefaultDrivers::CLAUDE_CODE,
                'model' => $model,
            ])->assertRedirect()->assertInertiaFlash(CreateMainAgentController::CREATED_AGENT);
        }

        $made = Agent::query()->where('profile_key', ProfileBase::mainAgent()->key)->where('name', 'like', 'Agent %')
            ->orderBy('name')->get();

        $this->assertSame(['Agent 2', 'Agent 3'], $made->pluck('name')->all());
        $this->assertSame(
            ['claude-opus-5-5', 'claude-sonnet-5-5'],
            $made->map(fn (Agent $agent) => AgentStartChoice::findFor($agent->id)?->model)->all(),
        );
    }

    public function test_a_lost_reply_asked_again_answers_the_same_agent_and_a_changed_body_makes_none(): void
    {
        $this->journal->owner()->idleAgent('Main', 'main-agent');
        $body = [
            'requestId' => strtolower((string) Str::ulid()),
            'driver' => DefaultDrivers::CLAUDE_CODE,
            'model' => 'claude-opus-5-5',
        ];
        $agents = fn () => Agent::query()->where('name', 'like', 'Agent %')->pluck('id')->all();

        // The page sends its request key as the Idempotency-Key header, the same on a repeat of the same post.
        $key = ['Idempotency-Key' => $body['requestId']];

        $this->journal->route('POST', 'agents.create-main', payload: $body, headers: $key)->assertRedirect();
        $first = $agents();
        $this->journal->route('POST', 'agents.create-main', payload: $body, headers: $key)
            ->assertRedirect()
            ->assertInertiaFlash(CreateMainAgentController::CREATED_AGENT, $first[0]);
        $this->journal->route('POST', 'agents.create-main', payload: [...$body, 'model' => 'claude-sonnet-5-5'], headers: $key);

        $this->assertSame([1, $first], [count($first), $agents()]);
    }

    public function test_a_place_the_owner_may_not_start_in_makes_no_agent_and_names_nothing_of_it(): void
    {
        $this->journal->owner()->idleAgent('Main', 'main-agent');
        $agents = Agent::query()->count();

        $this->journal->route('POST', 'agents.create-main', payload: [
            'requestId' => strtolower((string) Str::ulid()),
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

        $this->journal->route('POST', 'agents.create-main', payload: [
            'requestId' => strtolower((string) Str::ulid()),
            'driver' => DefaultDrivers::CLAUDE_CODE,
            'model' => 'default',
            'sourceType' => 'laptop',
            'sourceId' => strtolower((string) Str::ulid()),
            'workspaceMode' => 'direct',
        ])->assertSessionHasErrors('sourceType');
    }

    public function test_a_title_or_first_message_without_an_effort_does_not_validate(): void
    {
        $this->journal->owner();

        $this->journal->route('POST', 'agents.create-main', payload: [
            'requestId' => strtolower((string) Str::ulid()),
            'driver' => DefaultDrivers::CLAUDE_CODE,
            'model' => 'default',
            'title' => 'Fix the queue',
        ])->assertSessionHasErrors('effort');
    }

    public function test_a_title_over_120_characters_does_not_validate(): void
    {
        $this->journal->owner();

        $this->journal->route('POST', 'agents.create-main', payload: [
            'requestId' => strtolower((string) Str::ulid()),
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
                'requestId' => strtolower((string) Str::ulid()),
                'driver' => DefaultDrivers::CLAUDE_CODE,
                'model' => 'default',
            ])
            ->reply(CreateMainAgentCommand::class, $created)
            ->expects(CreateMainAgentCommand::class, [
                'workspace' => TestProjects::localWorkspace(),
                'driver' => DefaultDrivers::CLAUDE_CODE,
                'model' => 'default',
                'account' => null,
            ]);
    }
}
