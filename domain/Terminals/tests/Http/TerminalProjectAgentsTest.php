<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Http;

use App\Drivers\Codex\AppServerDriver;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Options\None;
use App\Engine\Sessions\Commands\RecordHookCall\RecordHookCallCommand;
use App\Http\Enums\StateTone;
use Domain\Chat\Enums\ChatAgentStatus;
use Domain\Core\Agents\Models\Agent;
use Domain\Projects\Contracts\WorkingProjectReader;
use Domain\Projects\Http\Support\ProjectDeletionReader;
use Domain\Projects\Models\Project;
use Domain\Terminals\Commands\DisconnectTerminalChat\DisconnectTerminalChatCommand;
use Domain\Terminals\Commands\RequestTerminalChatContinuation\RequestTerminalChatContinuationCommand;
use Domain\Terminals\Data\RequestTerminalChatContinuationData;
use Domain\Terminals\Http\Extensions\ContinuationPagePart;
use Domain\Terminals\Http\Extensions\TerminalProjectAgents;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Tests\Concerns\StartsTerminalChats;
use Illuminate\Support\Collection;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\Tests;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[Tests(TerminalProjectAgents::class, ContinuationPagePart::class)]
final class TerminalProjectAgentsTest extends EngineTestCase
{
    use StartsTerminalChats;

    public function test_an_agent_in_a_connected_terminal_works_in_its_project_until_the_terminal_disconnects(): void
    {
        $run = $this->startedChat();
        $chat = TerminalChat::query()->forRun($run->id)->firstOrFail();
        $name = $chat->agentActor->name();

        $this->showsProjectOf($chat, fn (AssertableInertia $page) => $page
            ->where('sections.facts.0', trans_choice('projects.page.facts.agents', 1))
            ->where('sections.agents.count', 1)
            ->where('sections.agents.rows.0.text', $name)
            ->where('sections.agents.rows.0.line', __('terminals.project_agents.place'))
            ->where('sections.agents.rows.0.badge.label', __('agents.facts.local'))
            ->where('sections.agents.rows.0.state.label', ChatAgentStatus::Idle->label())
            ->where('sections.chats.rows.0.href', route('chats.show', $chat->inbox_id))
            ->where('sections.moments', fn (Collection $moments): bool => $moments->contains(
                'text',
                __('projects.page.moments.started', ['name' => $name]),
            )));

        $working = $this->app->make(WorkingProjectReader::class);

        $this->assertSame($chat->project_id, $working->projectOf($chat->agent_actor_id)->get());

        $project = Project::query()->findOrFail($chat->project_id);

        $this->assertStringContainsString(
            $name,
            $this->app->make(ProjectDeletionReader::class)->deletionOf($project)->toJson(),
        );

        $prompt = new HookCall(
            'UserPromptSubmit',
            [],
            ToolType::Other,
            shellCall: None::create(),
            toolSummary: None::create(),
        );

        $this->dispatch(new RecordHookCallCommand($run->id, $prompt, HookResponse::neutral()));

        $this->showsProjectOf($chat, fn (AssertableInertia $page) => $page
            ->where('sections.agents.rows.0.state.label', ChatAgentStatus::Working->label()));

        $this->dispatch(new DisconnectTerminalChatCommand($chat->id));

        $this->showsProjectOf($chat, fn (AssertableInertia $page) => $page
            ->where('sections.facts', [])
            ->missing('sections.agents')
            ->missing('sections.chats'));

        $this->assertTrue($working->projectOf($chat->agent_actor_id)->isEmpty());
    }

    public function test_an_agent_works_in_the_linked_folder_unless_its_terminal_made_a_copy(): void
    {
        $run = $this->startedChat();
        $chat = TerminalChat::query()->forRun($run->id)->firstOrFail();
        $working = $this->app->make(WorkingProjectReader::class);

        $this->assertTrue($working->isInLinkedFolder($chat->agent_actor_id));

        $this->moveToCopy($chat);

        $this->assertFalse($working->isInLinkedFolder($chat->agent_actor_id));
    }

    public function test_a_terminal_that_waits_to_go_on_with_a_chat_can_be_allowed_on_the_page_of_its_project(): void
    {
        $run = $this->startedChat();
        $chat = TerminalChat::query()->forRun($run->id)->firstOrFail();

        $this->dispatch(new DisconnectTerminalChatCommand($chat->id));

        $request = RequestTerminalChatContinuationData::new('ABC123', hash('sha256', 'a-secret'), 'laptop');

        $this->dispatch(new RequestTerminalChatContinuationCommand($chat->id, $request));

        $this->showsProjectOf($chat, fn (AssertableInertia $page) => $page
            ->where('sections.notices.0.tone', StateTone::Warn->value)
            ->where('sections.notices.0.text', str_contains(?, 'ABC123'))
            ->where('sections.notices.0.actions.0.label', __('terminals.continuation.allow')));

        $this->actingOwner();

        $response = $this->get(route('projects.show', $chat->project_id))->assertOk();

        $this->assertStringNotContainsString('ABC123', (string) $response->getContent());
    }

    public function test_a_subagent_without_a_terminal_shows_the_worktree_it_works_in(): void
    {
        $run = $this->startedChat();
        $chat = TerminalChat::query()->forRun($run->id)->firstOrFail();
        $agent = Agent::query()->forActorIds([$chat->agent_actor_id])->sole();

        $this->runWithoutTerminal($agent);

        $this->showsProjectOf($chat, fn (AssertableInertia $page) => $page
            ->where('sections.agents.rows.0.line', __('terminals.project_agents.folder')));

        $this->workInWorktree($chat, 'journal/ada');

        $this->showsProjectOf($chat, fn (AssertableInertia $page) => $page
            ->where('sections.agents.rows.0.line', __('terminals.project_agents.copy', ['branch' => 'journal/ada'])));
    }

    /**
     * Opens the page of the chat's project and checks it.
     *
     * @param  TerminalChat  $chat
     * @param  callable(AssertableInertia): AssertableInertia  $check
     */
    private function showsProjectOf(TerminalChat $chat, callable $check): void
    {
        $this->get(route('projects.show', $chat->project_id))->assertInertia($check);
    }

    /**
     * The terminal of the chat works in a copy it made of the folder.
     */
    #[WritesRecords('a copy only a terminal on a machine makes')]
    private function moveToCopy(TerminalChat $chat): void
    {
        $this->seedAsCommand(static fn (): bool => $chat->forceFill(['is_in_copy' => true])->save());
    }

    /**
     * The chat works on a branch of its own.
     */
    #[WritesRecords('a worktree only a terminal on a machine makes')]
    private function workInWorktree(TerminalChat $chat, string $branch): void
    {
        $this->seedAsCommand(static fn (): bool => $chat->forceFill(['copy_branch' => $branch])->save());
    }

    /**
     * The agent runs without a terminal, as one that another agent started does.
     */
    #[WritesRecords('a subagent only a terminal on a machine starts')]
    private function runWithoutTerminal(Agent $agent): void
    {
        $this->seedAsCommand(static fn (): bool => $agent->forceFill(['driver' => AppServerDriver::class])->save());
    }
}
