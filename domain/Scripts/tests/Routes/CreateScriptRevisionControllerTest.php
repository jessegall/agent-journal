<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\Routes;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Scripts\Data\CreateScriptData;
use Domain\Scripts\Http\Controllers\CreateScriptRevisionController;
use Domain\Scripts\ScriptsStore;

#[Tests(CreateScriptRevisionController::class)]
final class CreateScriptRevisionControllerTest extends EngineTestCase
{
    public function test_a_post_saves_the_working_copy_as_a_revision_and_goes_back(): void
    {
        $actor = $this->actor();
        $script = $this->domain(ScriptsStore::class)->create($actor, CreateScriptData::from([
            'name' => 'Review',
            'source' => "ON PromptSubmitted\n  YIELD \"Read the diff.\"\nEND\n",
        ]));

        $this->from('/scripts')->post("/scripts/{$script->id}/revisions")->assertRedirect('/scripts');

        $this->assertDatabaseHas('script_revisions', ['script_id' => $script->id, 'number' => 1]);
    }
}
