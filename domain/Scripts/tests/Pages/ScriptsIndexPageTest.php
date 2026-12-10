<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\Pages;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Scripts\Data\CreateScriptData;
use Domain\Scripts\Http\Pages\ScriptsIndexPage;
use Domain\Scripts\Resources\ScriptResource;
use Domain\Scripts\ScriptsDomain;
use Inertia\Testing\AssertableInertia;

#[Tests(ScriptsIndexPage::class)]
final class ScriptsIndexPageTest extends EngineTestCase
{
    public function test_the_scripts_show_newest_first(): void
    {
        $this->script();
        $newest = $this->script();

        $this->get('/scripts')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('scripts/Index')
            ->where('frame.title', 'Scripts')
            ->has('results.items', 2)
            ->where('results.items.0.key', $newest->id));
    }

    private function script(): ScriptResource
    {
        return $this->domain(ScriptsDomain::class)->create($this->actor(), new CreateScriptData('Review', "ON PromptSubmitted\n  YIELD \"Read the diff.\"\nEND\n"));
    }
}
