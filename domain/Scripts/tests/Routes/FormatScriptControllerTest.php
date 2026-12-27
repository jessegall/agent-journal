<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\Routes;

use App\Engine\Options\None;
use Domain\Scripts\Commands\CreateScript\CreateScriptCommand;
use Domain\Scripts\Data\CreateScriptData;
use Domain\Scripts\Http\Controllers\FormatScriptController;
use Domain\Scripts\Language\ScriptFormatter;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(FormatScriptController::class)]
final class FormatScriptControllerTest extends EngineTestCase
{
    public function test_the_typed_text_comes_back_in_its_order_and_nothing_is_saved(): void
    {
        $this->actor();

        $script = $this->dispatch(
            new CreateScriptCommand(
                None::create(),
                CreateScriptData::new(
                    name: 'Format',
                    source: "ON Journal.Agents.Hooks.StopRequested AS hook\n  STOP\nEND\n",
                ),
            ),
        );

        $typed = "ON StopRequested AS hook\n  STOP\nEND\nUSE Journal.Agents.Hooks\n";

        $this->from("/scripts/{$script->id}")
            ->post("/scripts/{$script->id}/format", ['text' => $typed])
            ->assertInertiaFlash('scriptText', ScriptFormatter::format($typed));

        $this->assertDatabaseHas('scripts', [
            'id' => $script->id,
            'source' => $script->source,
        ]);
    }
}
