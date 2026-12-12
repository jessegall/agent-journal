<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\Pages;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Scripts\Data\CreateScriptData;
use Domain\Scripts\Http\Pages\ScriptShowPage;
use Domain\Scripts\Resources\ScriptResource;
use Domain\Scripts\ScriptsStore;
use Inertia\Testing\AssertableInertia;

#[Tests(ScriptShowPage::class)]
final class ScriptShowPageTest extends EngineTestCase
{
    public function test_the_script_shows_beside_the_list(): void
    {
        $script = $this->script();

        $this->get("/scripts/{$script->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->component('scripts/Index')
            ->where('selectedKey', $script->id)
            ->where('frame.slotComponent.path', 'components/reader/ScriptReader')
            ->where('reader.title', 'Review')
            ->where('reader.meta', 'Script')
            ->where('script.source', "ON PromptSubmitted\n  YIELD \"Read the diff.\"\nEND\n")
            ->where('vocabulary.keywords.0', 'ON')
            ->where('vocabulary.hooks.1', 'PromptSubmitted'));
    }

    public function test_an_unknown_script_is_not_found(): void
    {
        $this->actor();
        $this->withExceptionHandling();

        $this->get('/scripts/01JABCDEFGHJKMNPQRSTVWXYZ0')->assertNotFound();
    }

    private function script(): ScriptResource
    {
        return $this->domain(ScriptsStore::class)->create($this->actor(), CreateScriptData::from([
            'name' => 'Review',
            'source' => "ON PromptSubmitted\n  YIELD \"Read the diff.\"\nEND\n",
        ]));
    }
}
