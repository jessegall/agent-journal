<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\Http;

use Domain\Scripts\Http\Controllers\CreateScriptController;
use Domain\Scripts\Models\Script;
use Domain\Scripts\Tests\Support\SeedsScripts;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(CreateScriptController::class)]
final class CreateScriptControllerTest extends EngineTestCase
{
    use SeedsScripts;

    public function test_a_new_script_opens_on_its_own_page(): void
    {
        $this->actor();

        $response = $this->post('/scripts', [
            'name' => 'Greeting',
            'source' => self::SOURCE,
        ])->assertSessionHasNoErrors();

        $script = Script::query()->sole();

        $response->assertRedirect(route('scripts.show', $script->id));

        $this->assertSame('Greeting', $script->name);
    }

    public function test_a_script_without_a_name_is_refused_at_its_field(): void
    {
        $this->actor();
        $this->withExceptionHandling();

        $this->post('/scripts', ['source' => self::SOURCE])->assertSessionHasErrors('name');

        $this->assertDatabaseCount('scripts', 0);
    }
}
