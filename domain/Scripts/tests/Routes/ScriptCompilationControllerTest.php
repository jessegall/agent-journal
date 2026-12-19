<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\Routes;

use App\Engine\Options\None;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Scripts\Commands\CreateScript\CreateScriptCommand;
use Domain\Scripts\Data\CreateScriptData;
use Domain\Scripts\Http\Controllers\ScriptCompilationController;

#[Tests(ScriptCompilationController::class)]
final class ScriptCompilationControllerTest extends EngineTestCase
{
    public function test_a_typed_text_with_a_mistake_comes_back_with_its_line_and_nothing_is_saved(): void
    {
        $this->actor();

        $script = $this->dispatch(
            new CreateScriptCommand(
                None::create(),
                CreateScriptData::new(
                    name: 'Check',
                    source: "ON Journal.Agents.Hooks.StopRequested AS hook\n  STOP\nEND\n",
                ),
            ),
        );

        $this->from("/scripts/{$script->id}")
            ->post('/scripts/compile', ['text' => "ON Journal.Agents.Hooks.PromptSubmitted AS hook\n  NOTHING\nEND\n"])
            ->assertInertiaFlash('scriptCompilation.problems.0.line', 2);

        $this->assertDatabaseHas('scripts', [
            'id' => $script->id,
            'source' => $script->source,
        ]);
    }
}
