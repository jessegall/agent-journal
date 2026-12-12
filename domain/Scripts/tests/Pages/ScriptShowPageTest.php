<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\Pages;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Scripts\Commands\CreateScriptTestRun\CreateScriptTestRunCommand;
use Domain\Scripts\Data\CreateScriptData;
use Domain\Scripts\Data\CreateScriptTestRunData;
use Domain\Scripts\Http\Pages\ScriptShowPage;
use Domain\Scripts\Resources\ScriptResource;
use Domain\Scripts\ScriptsApi;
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

    public function test_the_page_sends_the_flow_of_the_compiled_script(): void
    {
        $script = $this->script();

        $this->get("/scripts/{$script->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('revisionNumber', 0)
            ->has('compilation.problems', 0)
            ->has('compilation.flows', 1)
            ->where('compilation.flows.0.trigger', 'PromptSubmitted')
            ->where('compilation.flows.0.line', 1)
            ->where('compilation.flows.0.endLine', 3)
            ->where('compilation.flows.0.steps.0.keyword', 'YIELD')
            ->where('compilation.flows.0.steps.0.line', 2)
            ->etc());
    }

    public function test_the_newest_test_run_shows_and_another_one_when_it_is_chosen(): void
    {
        $script = $this->script();

        $case = [
            'trigger' => 'PromptSubmitted',
            'situation' => 'a question',
            'expected' => 'output',
        ];

        $failing = [
            ...$case,
            'expected' => 'nothing',
        ];

        $bothData = CreateScriptTestRunData::from(['cases' => [$case, $failing]]);
        $oneData = CreateScriptTestRunData::from(['cases' => [$case]]);
        $first = $this->dispatch(new CreateScriptTestRunCommand($script->id, $bothData));
        $newest = $this->dispatch(new CreateScriptTestRunCommand($script->id, $oneData));

        $this->get(route('scripts.show', ['script' => $script->id]))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('test.runId', $newest->id)
            ->has('test.runs', 2)
            ->has('test.items', 1)
            ->where('test.failedLabel', '')
            ->etc());

        $this->get(route('scripts.show', [
            'script' => $script->id,
            'testRun' => $first->id,
        ]))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('test.runId', $first->id)
            ->where('test.items.1.hasPassed', false)
            ->where('test.items.1.lines', [2])
            ->etc());
    }

    public function test_a_working_copy_that_does_not_parse_shows_its_problem(): void
    {
        $script = $this->script();

        $this->post("/scripts/{$script->id}", ['workingCopy' => "ON PromptSubmitted\n  NOTHING\nEND\n"]);

        $this->get("/scripts/{$script->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->has('compilation.problems', 1)
            ->where('compilation.problems.0.line', 2)
            ->has('compilation.flows', 0)
            ->etc());
    }

    public function test_an_unknown_script_is_not_found(): void
    {
        $this->actor();
        $this->withExceptionHandling();

        $this->get('/scripts/01JABCDEFGHJKMNPQRSTVWXYZ0')->assertNotFound();
    }

    private function script(): ScriptResource
    {
        $this->actor();

        return $this->domain(ScriptsApi::class)->create(CreateScriptData::from([
            'name' => 'Review',
            'source' => "ON PromptSubmitted\n  YIELD \"Read the diff.\"\nEND\n",
        ]));
    }
}
