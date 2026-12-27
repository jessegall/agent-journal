<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\Routes;

use App\Engine\Options\None;
use Domain\Scripts\Commands\CreateScript\CreateScriptCommand;
use Domain\Scripts\Data\CreateScriptData;
use Domain\Scripts\Http\Controllers\UpdateScriptController;
use Domain\Scripts\Resources\ScriptResource;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(UpdateScriptController::class)]
final class UpdateScriptControllerTest extends EngineTestCase
{
    public function test_a_post_saves_the_script_and_goes_back(): void
    {
        $script = $this->script();
        $source = "ON Journal.Agents.Hooks.PromptSubmitted AS hook\n  SEND \"Run the tests.\"\nEND\n";

        $response = $this->from("/scripts/{$script->id}")->post("/scripts/{$script->id}", [
            'name' => 'Review',
            'source' => $source,
        ]);

        $response->assertRedirect("/scripts/{$script->id}")->assertInertiaFlash('notice', $script->actionNotice());

        $this->assertDatabaseHas('scripts', [
            'id' => $script->id,
            'source' => $source,
        ]);
    }

    public function test_a_script_that_does_not_read_is_refused(): void
    {
        $this->withExceptionHandling();

        $script = $this->script();

        $this->from("/scripts/{$script->id}")->post("/scripts/{$script->id}", [
            'name' => 'Review',
            'source' => 'ON',
        ])
            ->assertRedirect("/scripts/{$script->id}")
            ->assertSessionHasErrors('source');

        $this->assertDatabaseHas('scripts', [
            'id' => $script->id,
            'source' => $script->source,
        ]);
    }

    private function script(): ScriptResource
    {
        $source = "ON Journal.Agents.Hooks.PromptSubmitted AS hook\n  SEND \"Read the diff.\"\nEND\n";

        $this->actor();

        return $this->dispatch(
            new CreateScriptCommand(None::create(), CreateScriptData::new(name: 'Review', source: $source)),
        );
    }
}
