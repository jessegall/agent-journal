<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\States;

use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use App\Engine\States\Enums\HookType;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Actors\ActorsApi;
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
    private const string SAMPLE_READ_THE_DIFF = 'Read the diff.';

    private const string SAMPLE_TASK = 'Answer it';

    public function test_a_saved_script_returns_an_agent_s_hook(): void
    {
        $user = $this->actor();
        $agent = $this->domain(ActorsApi::class)->create();
        $source = "ON Journal.Agents.Hooks.PromptSubmitted\n  IF hook.prompt == \"review\"\n    YIELD \"Read the diff.\"\n  END\nEND\n";

        $this->domain(ScriptsApi::class)->create(CreateScriptData::from(['name' => 'Review', 'source' => $source]));

        $call = new HookCall('UserPromptSubmit', '', None::create(), ['prompt' => 'review'], ToolType::Other, None::create());

        $response = $this->dispatch(new ListenHookCommand($agent->id, $call));

        $this->assertSame(self::SAMPLE_READ_THE_DIFF, $response->context);
    }

    public function test_every_hook_of_an_agent_runs_the_handlers_that_wait_for_it(): void
    {
        $this->actor();

        $agent = $this->domain(ActorsApi::class)->create();

        foreach (HookType::cases() as $hookType) {
            $source = "USE Journal.Agents.Hooks\nON {$hookType->name}\n  YIELD \"{$hookType->name}\"\nEND\n";
            $data = CreateScriptData::from(['name' => $hookType->name, 'source' => $source]);

            $this->domain(ScriptsApi::class)->create($data);
        }

        foreach (HookType::cases() as $hookType) {
            $call = new HookCall($hookType->value, 'Bash', None::create(), [], ToolType::Other, None::create());
            $response = $this->dispatch(new ListenHookCommand($agent->id, $call));

            $this->assertSame($hookType->name, $response->context, $hookType->name);
        }
    }

    public function test_a_message_in_a_chat_of_the_agent_runs_its_handler_as_the_agent(): void
    {
        $user = $this->actor();
        $agentId = $this->domain(ActorsApi::class)->create()->id;
        $agent = $this->domain(ActorsApi::class)->findOrFail($agentId);

        $this->createTaskScript();

        $inbox = $this->domain(InboxesApi::class)->create(CreateInboxData::from(['label' => 'Handover']), [
            $user,
            $agent,
        ]);

        $this->domain(InboxesApi::class)->createMessage($inbox->id, CreateMessageData::from(['body' => self::SAMPLE_TASK]));

        $this->assertDatabaseHas('tasks', ['title' => self::SAMPLE_TASK, 'actor_id' => $agent->id]);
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

    /**
     * Saves a script that creates a task named after every message written in a chat of its agent.
     */
    private function createTaskScript(): void
    {
        $source = "USE Journal.Inboxes.Events\n\nON MessageCreated\n  DISPATCH Domain.Tasks.Commands.CreateTask.CreateTaskCommand(title: event.body, brief: \"From a script.\")\nEND\n";

        $this->domain(ScriptsApi::class)->create(CreateScriptData::from([
            'name' => 'Note each message',
            'source' => $source,
        ]));
    }
}
