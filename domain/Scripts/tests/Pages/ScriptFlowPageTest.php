<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\Pages;

use App\Engine\Options\None;
use Domain\Scripts\Commands\CreateScript\CreateScriptCommand;
use Domain\Scripts\Data\CreateScriptData;
use Domain\Scripts\Http\Pages\ScriptFlowPage;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ScriptFlowPage::class)]
final class ScriptFlowPageTest extends EngineTestCase
{
    public function test_the_page_opens_the_flow_of_the_script_beside_it(): void
    {
        $this->actor();

        $script = $this->dispatch(
            new CreateScriptCommand(
                None::create(),
                CreateScriptData::new(
                    name: 'Review',
                    source: "ON Journal.Agents.Hooks.PromptSubmitted AS hook\n  SEND \"Read the diff.\"\nEND\n",
                ),
            ),
        );

        $this->get(route('scripts.flow', $script->id))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('panel.openKey', 'flow')
            ->where('panel.component.path', 'components/reader/ScriptFlowPanel')
            ->has('compilation.flows', 1)
            ->etc());
    }
}
