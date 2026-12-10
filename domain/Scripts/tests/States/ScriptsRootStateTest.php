<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\States;

use App\Engine\Actors\KeyedActor;
use App\Engine\Drivers\HookCall;
use App\Engine\States\Commands\HearHook\HearHookCommand;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Actors\ActorsDomain;
use Domain\Scripts\Data\CreateScriptData;
use Domain\Scripts\ScriptsDomain;
use Domain\Scripts\States\ScriptsRootState;
use PhpOption\None;

#[Tests(ScriptsRootState::class)]
final class ScriptsRootStateTest extends EngineTestCase
{
    public function test_a_saved_script_answers_an_agent_s_hook(): void
    {
        $person = $this->actor();
        $agent = $this->domain(ActorsDomain::class)->create(KeyedActor::fresh());
        $source = "ON PromptSubmitted\n  IF hook.prompt.text == \"review\"\n    YIELD \"Read the diff.\"\n  END\nEND\n";
        $this->domain(ScriptsDomain::class)->create($person, new CreateScriptData('Review', $source));
        $call = new HookCall('UserPromptSubmit', '', None::create(), ['prompt' => 'review']);

        $answer = $this->dispatch(new HearHookCommand($agent->id, $call));

        $this->assertSame('Read the diff.', $answer->context);
    }
}
