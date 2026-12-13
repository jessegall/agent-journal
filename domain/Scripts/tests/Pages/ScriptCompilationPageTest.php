<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\Pages;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Scripts\Data\CreateScriptData;
use Domain\Scripts\Http\Pages\ScriptCompilationPage;
use Domain\Scripts\Resources\ScriptResource;
use Domain\Scripts\ScriptsApi;
use Inertia\Testing\AssertableInertia;
use Override;
use Tests\Engine\Fixtures\EchoWordsDomain;

#[Tests(ScriptCompilationPage::class)]
final class ScriptCompilationPageTest extends EngineTestCase
{
    public function test_the_script_shows_beside_the_list(): void
    {
        $script = $this->script();

        $this->get("/scripts/{$script->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->component('list/Index')
            ->where('selectedKey', $script->id)
            ->where('frame.slotComponent.path', 'components/reader/ScriptReader')
            ->where('reader.title', 'Review')
            ->where('reader.meta', 'Script')
            ->where('script.source', "ON Journal.Agents.Hooks.PromptSubmitted\n  YIELD \"Read the diff.\"\nEND\n")
            ->where('vocabulary.keywords.0', 'USE')
            ->where('vocabulary.hooks.3', 'Journal.Agents.Hooks.PromptSubmitted'));
    }

    public function test_the_editor_offers_the_words_every_enabled_domain_adds(): void
    {
        $script = $this->script();
        $keywords = $this->get("/scripts/{$script->id}")->inertiaProps('vocabulary.keywords');

        $this->assertContains('ECHO', $keywords);
        $this->assertContains('ELSE', $keywords);
        $this->assertNotContains('RUN', $keywords);
    }

    public function test_a_script_without_a_scope_says_it_runs_for_nobody(): void
    {
        $script = $this->script();

        $this->get("/scripts/{$script->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('compilation.scopeNotice', __('scripts.data.script_compilation.scope_notice'))
            ->etc());
    }

    public function test_the_page_sends_the_flow_of_the_compiled_script(): void
    {
        $script = $this->script();

        $this->get("/scripts/{$script->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->has('compilation.problems', 0)
            ->has('compilation.flows', 1)
            ->where('compilation.flows.0.trigger', 'Journal.Agents.Hooks.PromptSubmitted')
            ->where('compilation.flows.0.line', 1)
            ->where('compilation.flows.0.endLine', 3)
            ->where('compilation.flows.0.steps.0.keyword', 'YIELD')
            ->where('compilation.flows.0.steps.0.line', 2)
            ->etc());
    }

    public function test_the_panels_are_listed_in_their_order_with_the_first_open(): void
    {
        $script = $this->script();

        $this->get("/scripts/{$script->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('panel.openKey', 'check')
            ->where('panel.tabs.0.href', route('scripts.show', $script->id))
            ->where('panel.tabs.1.key', 'flow')
            ->where('panel.tabs.2.key', 'test')
            ->where('panel.component.path', 'components/reader/ScriptCompilationPanel')
            ->missing('test'));
    }

    public function test_a_working_copy_with_a_mistake_shows_it_and_the_flow_of_what_reads(): void
    {
        $script = $this->script();

        $this->post("/scripts/{$script->id}", ['workingCopy' => "ON Journal.Agents.Hooks.PromptSubmitted\n  NOTHING\nEND\n"]);

        $this->get("/scripts/{$script->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->has('compilation.problems', 1)
            ->where('compilation.problems.0.line', 2)
            ->has('compilation.flows', 1)
            ->etc());
    }

    public function test_an_unknown_script_is_not_found(): void
    {
        $this->actor();
        $this->withExceptionHandling();

        $this->get('/scripts/01JABCDEFGHJKMNPQRSTVWXYZ0')->assertNotFound();
    }

    /**
     * @return ScriptResource
     */
    private function script(): ScriptResource
    {
        $this->actor();

        return $this->domain(ScriptsApi::class)->create(CreateScriptData::from([
            'name' => 'Review',
            'source' => "ON Journal.Agents.Hooks.PromptSubmitted\n  YIELD \"Read the diff.\"\nEND\n",
        ]));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function extraDomains(): array
    {
        return [
            EchoWordsDomain::class,
        ];
    }
}
