<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\Pages;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Scripts\Http\Pages\ScriptNewPage;
use Inertia\Testing\AssertableInertia;

#[Tests(ScriptNewPage::class)]
final class ScriptNewPageTest extends EngineTestCase
{
    public function test_a_new_script_opens_the_editor_with_where_it_is_created_and_checked(): void
    {
        $this->actor();

        $this->get(route('scripts.new'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('createHref', route('scripts.create'))
            ->where('compileHref', route('scripts.compile'))
            ->where('frame.isListHidden', true)
            ->has('vocabulary.keywords')
            ->etc());
    }

    public function test_save_creates_the_script_and_opens_it(): void
    {
        $this->actor();

        $this->post(route('scripts.create'), [
            'name' => 'Greeting',
            'source' => "ON Journal.Agents.Hooks.StopRequested\n  STOP\nEND\n",
        ])->assertRedirect();

        $this->assertDatabaseHas('scripts', ['name' => 'Greeting']);
    }
}
