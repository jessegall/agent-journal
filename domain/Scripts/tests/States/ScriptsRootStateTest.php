<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\States;

use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Actors\ActorsStore;
use Domain\Questions\Data\CreateQuestionData;
use Domain\Questions\QuestionsStore;
use Domain\Scripts\Data\CreateScriptData;
use Domain\Scripts\ScriptsStore;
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
        $agent = $this->domain(ActorsStore::class)->create();
        $source = "ON PromptSubmitted\n  IF hook.prompt.text == \"review\"\n    YIELD \"Read the diff.\"\n  END\nEND\n";

        $this->domain(ScriptsStore::class)->create(CreateScriptData::from(['name' => 'Review', 'source' => $source]));

        $call = new HookCall('UserPromptSubmit', '', None::create(), ['prompt' => 'review'], ToolType::Other, None::create());

        $response = $this->dispatch(new ListenHookCommand($agent->id, $call));

        $this->assertSame(self::SAMPLE_READ_THE_DIFF, $response->context);
    }

    public function test_what_a_script_does_on_a_users_event_is_done_by_its_agent(): void
    {
        $user = $this->actor();
        $agent = $this->domain(ActorsStore::class)->create();

        $this->domain(ScriptsStore::class)->create(CreateScriptData::from([
            'name' => 'Note each question',
            'source' => "ON EVENT Domain.Questions.Events.QuestionCreated\n  DISPATCH Domain.Tasks.Commands.CreateTask.CreateTaskCommand(title: \"".self::SAMPLE_TASK."\", brief: \"From a script.\")\nEND\n",
        ]));

        $this->domain(QuestionsStore::class)->create(CreateQuestionData::from([
            'title' => 'Which database?',
            'context' => 'It must hold text.',
            'options' => [
                'One',
                'Two',
            ],
        ]));

        $this->assertDatabaseHas('tasks', ['title' => self::SAMPLE_TASK, 'actor_id' => $agent->id]);
        $this->assertDatabaseMissing('tasks', ['actor_id' => $user->getKey()]);
    }
}
