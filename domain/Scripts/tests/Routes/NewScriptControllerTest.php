<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\Routes;

use Domain\Scripts\Http\Controllers\NewScriptController;
use Domain\Scripts\Models\Script;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(NewScriptController::class)]
final class NewScriptControllerTest extends EngineTestCase
{
    public function test_a_new_script_opens_in_the_editor_with_its_panels(): void
    {
        $this->actor();

        $response = $this->post(route('scripts.new'));
        $script = Script::query()->newestFirst()->firstOrFail();

        $response->assertRedirect(route('scripts.show', $script->id));
        $this->assertSame(__('scripts.new_script.untitled'), $script->name);
    }
}
