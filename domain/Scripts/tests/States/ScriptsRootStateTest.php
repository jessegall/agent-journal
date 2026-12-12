<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\States;

use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Actors\ActorsStore;
use Domain\Scripts\Data\CreateScriptData;
use Domain\Scripts\ScriptsStore;
use Domain\Scripts\States\ScriptsRootState;
use PhpOption\None;

#[Tests(ScriptsRootState::class)]
final class ScriptsRootStateTest extends EngineTestCase
{
    private const string SAMPLE_READ_THE_DIFF = 'Read the diff.';

    public function test_a_saved_script_returns_an_agent_s_hook(): void
    {
        $user = $this->actor();
        $agent = $this->domain(ActorsStore::class)->create();
        $source = "ON PromptSubmitted\n  IF hook.prompt.text == \"review\"\n    YIELD \"Read the diff.\"\n  END\nEND\n";

        $this->domain(ScriptsStore::class)->create($user, CreateScriptData::from([
            'name' => 'Review',
            'source' => $source,
        ]));

        $call = new HookCall('UserPromptSubmit', '', None::create(), ['prompt' => 'review'], ToolType::Other, None::create());

        $response = $this->dispatch(new ListenHookCommand($agent->id, $call));

        $this->assertSame(self::SAMPLE_READ_THE_DIFF, $response->context);
    }
}
