<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\Routes;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Scripts\Data\CreateScriptData;
use Domain\Scripts\Http\Controllers\UpdateScriptController;
use Domain\Scripts\Resources\ScriptResource;
use Domain\Scripts\ScriptsApi;

#[Tests(UpdateScriptController::class)]
final class UpdateScriptControllerTest extends EngineTestCase
{
    public function test_a_post_saves_the_script_and_goes_back(): void
    {
        $script = $this->script();
        $source = "ON Journal.Agents.Hooks.PromptSubmitted\n  YIELD \"Run the tests.\"\nEND";

        $response = $this->from("/scripts/{$script->id}")->post("/scripts/{$script->id}", [
            'name' => 'Review',
            'source' => $source,
        ]);

        $response->assertRedirect("/scripts/{$script->id}")->assertInertiaFlash('notice', $script->actionNotice());
        $this->assertDatabaseHas('scripts', ['id' => $script->id, 'source' => $source]);
    }

    public function test_the_typed_text_is_kept_to_its_last_line_without_a_notice(): void
    {
        $script = $this->script();
        $typed = "ON Journal.Agents.Hooks.PromptSubmitted\n  YIELD \"Read.\"\nEND\n\n";

        $this->from("/scripts/{$script->id}")->post("/scripts/{$script->id}", ['workingCopy' => $typed])
            ->assertRedirect("/scripts/{$script->id}")
            ->assertInertiaFlashMissing('notice');

        $this->assertDatabaseHas('scripts', ['id' => $script->id, 'working_copy' => $typed]);
    }

    public function test_a_text_that_was_emptied_is_kept_empty(): void
    {
        $script = $this->script();

        $this->from("/scripts/{$script->id}")->post("/scripts/{$script->id}", ['workingCopy' => '']);

        $this->assertDatabaseHas('scripts', ['id' => $script->id, 'working_copy' => '']);
    }

    public function test_a_script_that_does_not_read_is_refused(): void
    {
        $this->withExceptionHandling();

        $script = $this->script();

        $this->from("/scripts/{$script->id}")->post("/scripts/{$script->id}", ['name' => 'Review', 'source' => 'ON'])
            ->assertRedirect("/scripts/{$script->id}")
            ->assertSessionHasErrors('source');

        $this->assertDatabaseHas('scripts', ['id' => $script->id, 'source' => $script->source]);
    }

    private function script(): ScriptResource
    {
        $source = "ON Journal.Agents.Hooks.PromptSubmitted\n  YIELD \"Read the diff.\"\nEND\n";

        $this->actor();

        return $this->domain(ScriptsApi::class)->create(CreateScriptData::from([
            'name' => 'Review',
            'source' => $source,
        ]));
    }
}
