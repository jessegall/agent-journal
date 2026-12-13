<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\States;

use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use App\Engine\States\Enums\HookType;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Actors\ActorsApi;
use Domain\Core\Actors\Models\Actor;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\InboxesApi;
use Domain\Scripts\Data\CreateScriptData;
use Domain\Scripts\ScriptsApi;
use Domain\Scripts\States\ScriptsRootState;
use PhpOption\None;

#[Tests(ScriptsRootState::class)]
final class ScriptsRootStateTest extends EngineTestCase
{
    use SeedsAccounts;

    private const string SAMPLE_READ_THE_DIFF = 'Read the diff.';

    private const string SAMPLE_TASK = 'Answer it';

    public function test_a_saved_script_returns_an_agent_s_hook(): void
    {
        $user = $this->actor();
        $agent = $this->agentActor();
        $source = "GLOBAL SCOPE Journal.Actors.Scope.Agent\n\nON Journal.Agents.Hooks.PromptSubmitted\n  IF hook.prompt IS \"review\"\n    SEND \"Read the diff.\"\n  END\nEND\n";

        $this->domain(ScriptsApi::class)->create(CreateScriptData::from(['name' => 'Review', 'source' => $source]));

        $call = new HookCall('UserPromptSubmit', '', None::create(), ['prompt' => 'review'], ToolType::Other, None::create());

        $response = $this->dispatch(new ListenHookCommand($agent->getKey(), $call));

        $this->assertSame(self::SAMPLE_READ_THE_DIFF, $response->context);
    }

    public function test_every_hook_of_an_agent_runs_the_handlers_that_wait_for_it(): void
    {
        $this->actor();

        $agent = $this->agentActor();

        foreach (HookType::cases() as $hookType) {
            $source = "USE Journal.Agents.Hooks\n\nGLOBAL SCOPE Journal.Actors.Scope.Agent\n\nON {$hookType->name}\n  SEND \"{$hookType->name}\"\nEND\n";
            $data = CreateScriptData::from(['name' => $hookType->name, 'source' => $source]);

            $this->domain(ScriptsApi::class)->create($data);
        }

        foreach (HookType::cases() as $hookType) {
            $call = new HookCall($hookType->value, 'Bash', None::create(), [], ToolType::Other, None::create());
            $response = $this->dispatch(new ListenHookCommand($agent->getKey(), $call));
            $given = $response->context.$response->reason->getOrElse('');

            $this->assertStringContainsString($hookType->name, $given, $hookType->name);
        }
    }

    public function test_a_message_in_a_chat_of_the_agent_runs_its_handler_as_the_agent_whoever_wrote_it(): void
    {
        $user = $this->actor();
        $agent = $this->agentActor();

        $this->createTaskScript();

        $inbox = $this->domain(InboxesApi::class)->create(CreateInboxData::from(['label' => 'Handover']), [
            $user,
            $agent,
        ]);

        $data = CreateMessageData::from(['body' => self::SAMPLE_TASK]);

        $this->asActor($agent, fn () => $this->domain(InboxesApi::class)->createMessage($inbox->id, $data));

        $this->assertDatabaseHas('tasks', ['title' => self::SAMPLE_TASK, 'actor_id' => $agent->getKey()]);
    }

    public function test_a_message_in_a_chat_the_agent_is_not_in_runs_nothing(): void
    {
        $user = $this->actor();

        $this->domain(ActorsApi::class)->create();

        $this->createTaskScript();

        $inbox = $this->domain(InboxesApi::class)->create(CreateInboxData::from(['label' => 'Private']), [$user]);

        $this->domain(InboxesApi::class)->createMessage($inbox->id, CreateMessageData::from(['body' => self::SAMPLE_TASK]));

        $this->assertDatabaseMissing('tasks', ['title' => self::SAMPLE_TASK]);
    }

    public function test_a_script_without_a_scope_runs_for_nobody(): void
    {
        $this->actor();

        $agent = $this->agentActor();
        $source = "ON Journal.Agents.Hooks.PromptSubmitted\n  SEND \"Read the diff.\"\nEND\n";

        $this->domain(ScriptsApi::class)->create(CreateScriptData::from(['name' => 'Nobody', 'source' => $source]));

        $call = new HookCall('UserPromptSubmit', '', None::create(), ['prompt' => 'review'], ToolType::Other, None::create());
        $response = $this->dispatch(new ListenHookCommand($agent->getKey(), $call));

        $this->assertNotSame(self::SAMPLE_READ_THE_DIFF, $response->context);
    }

    public function test_a_local_scope_lets_one_handler_run_where_the_script_names_none(): void
    {
        $this->actor();

        $agent = $this->agentActor();
        $source = "USE Journal.Agents.Hooks\nUSE Journal.Actors.Scope\n\nLOCAL SCOPE Agent\nON PromptSubmitted\n  SEND \"Read the diff.\"\nEND\n";

        $this->domain(ScriptsApi::class)->create(CreateScriptData::from(['name' => 'Local', 'source' => $source]));

        $call = new HookCall('UserPromptSubmit', '', None::create(), ['prompt' => 'review'], ToolType::Other, None::create());
        $response = $this->dispatch(new ListenHookCommand($agent->getKey(), $call));

        $this->assertSame(self::SAMPLE_READ_THE_DIFF, $response->context);
    }

    public function test_a_handler_reads_the_actor_it_runs_for(): void
    {
        $this->actor();

        $agent = $this->agentActor();
        $source = "GLOBAL SCOPE Journal.Actors.Scope.Agent\n\nON Journal.Agents.Hooks.PromptSubmitted\n  IF actor.type IS \"Journal.Actors.Scope.Agent\" AND actor.id IS \"{$agent->getKey()}\"\n    SEND \"Read the diff.\"\n  END\nEND\n";

        $this->domain(ScriptsApi::class)->create(CreateScriptData::from(['name' => 'Actor', 'source' => $source]));

        $call = new HookCall('UserPromptSubmit', '', None::create(), ['prompt' => 'review'], ToolType::Other, None::create());
        $response = $this->dispatch(new ListenHookCommand($agent->getKey(), $call));

        $this->assertSame(self::SAMPLE_READ_THE_DIFF, $response->context);
    }

    public function test_a_line_sent_at_a_stop_refuses_the_stop_once_a_turn(): void
    {
        $this->actor();

        $agent = $this->agentActor();
        $source = "USE Journal.Agents.Hooks\n\nGLOBAL SCOPE Journal.Actors.Scope.Agent\n\nON StopRequested\n  SEND \"Name the tests you ran.\"\nEND\n";

        $this->domain(ScriptsApi::class)->create(CreateScriptData::from(['name' => 'Tests', 'source' => $source]));

        $stop = new HookCall('Stop', '', None::create(), [], ToolType::Other, None::create());
        $first = $this->dispatch(new ListenHookCommand($agent->getKey(), $stop));
        $second = $this->dispatch(new ListenHookCommand($agent->getKey(), $stop));

        $this->assertSame(HookDecision::Deny, $first->decision);
        $this->assertNotSame(HookDecision::Deny, $second->decision);
    }

    /**
     * The actor of a new agent, which scripts in the agent scope run for.
     */
    private function agentActor(): Actor
    {
        $agent = $this->agentOn($this->codexAccount('Scripts'));

        return $this->domain(ActorsApi::class)->findOrFail($agent->actorId);
    }

    /**
     * Saves a script that creates a task named after every message written in a chat of its agent.
     */
    private function createTaskScript(): void
    {
        $source = "USE Journal.Inboxes.Events\n\nGLOBAL SCOPE Journal.Actors.Scope.Agent\n\nON MessageCreated\n  DISPATCH Domain.Tasks.Commands.CreateTask.CreateTaskCommand(title: event.body, brief: \"From a script.\")\nEND\n";

        $this->domain(ScriptsApi::class)->create(CreateScriptData::from([
            'name' => 'Note each message',
            'source' => $source,
        ]));
    }
}
