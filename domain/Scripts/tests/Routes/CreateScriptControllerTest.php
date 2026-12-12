<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\Routes;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Scripts\Http\Controllers\CreateScriptController;

#[Tests(CreateScriptController::class)]
final class CreateScriptControllerTest extends EngineTestCase
{
    private const string SOURCE = "ON PromptSubmitted\n  YIELD \"Read the diff.\"\nEND\n";

    public function test_a_post_creates_the_script_and_goes_back(): void
    {
        $this->actor();

        $this->from(route('scripts.index'))->post(route('scripts.store'), [
            'name' => 'Review',
            'source' => self::SOURCE,
        ])->assertRedirect(route('scripts.index'));

        $this->assertDatabaseHas('scripts', ['name' => 'Review']);
    }

    public function test_a_post_without_its_fields_comes_back_with_errors(): void
    {
        $this->actor();
        $this->withExceptionHandling();

        $this->from(route('scripts.index'))->post(route('scripts.store'), [])->assertSessionHasErrors('name');

        $this->assertDatabaseCount('scripts', 0);
    }
}
