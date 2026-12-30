<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\Pages;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Options\None;
use Domain\Scripts\Commands\CreateScript\CreateScriptCommand;
use Domain\Scripts\Commands\CreateScriptTestRun\CreateScriptTestRunCommand;
use Domain\Scripts\Data\CreateScriptData;
use Domain\Scripts\Data\CreateScriptTestRunData;
use Domain\Scripts\Http\Pages\ScriptTestPage;
use Domain\Scripts\Resources\ScriptResource;
use Illuminate\Testing\Fluent\AssertableJson;
use Inertia\Testing\AssertableInertia;
use Mockery;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\OpensRecordMenus;

#[TestSubject(ScriptTestPage::class)]
final class ScriptTestPageTest extends EngineTestCase
{
    use OpensRecordMenus;

    public function test_a_script_without_a_run_sends_none(): void
    {
        $script = $this->script();

        $this->get("/scripts/{$script->id}/test")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('panel.openKey', 'test')
            ->where('test', null)
            ->etc());
    }

    public function test_the_newest_test_run_shows_and_another_one_when_it_is_chosen(): void
    {
        $script = $this->script();

        $case = [
            'trigger' => 'Journal.Agents.Hooks.PromptSubmitted',
            'situation' => 'a question',
            'actorType' => 'Agent',
            'expected' => 'output',
        ];

        $failing = [
            ...$case,
            'expected' => 'nothing',
        ];

        $bothData = CreateScriptTestRunData::new([$case, $failing]);
        $oneData = CreateScriptTestRunData::new([$case]);
        $first = $this->dispatch(new CreateScriptTestRunCommand($script->id, $bothData));
        $newest = $this->dispatch(new CreateScriptTestRunCommand($script->id, $oneData));

        $this->get(
            route('scripts.test', ['script' => $script->id]),
        )->assertInertia(fn (AssertableInertia $page) => $page
            ->where('panel.openKey', 'test')
            ->where('test.runId', $newest->id)
            ->has('test.runs', 2)
            ->has('test.items', 1)
            ->where('test.failedLabel', null)
            ->etc());

        $uri = route('scripts.test', [
            'script' => $script->id,
            'testRun' => $first->id,
        ]);

        $this->get($uri)->assertInertia(fn (AssertableInertia $page) => $page
            ->where('test.runId', $first->id)
            ->where('test.items.1.hasPassed', false)
            ->where('test.items.1.lines', [4])
            ->etc());
    }

    public function test_a_run_of_someone_who_is_gone_shows_no_id(): void
    {
        $script = $this->script();

        $case = [
            'trigger' => 'Journal.Agents.Hooks.PromptSubmitted',
            'situation' => 'a question',
            'actorType' => 'Agent',
            'expected' => 'output',
        ];

        $this->dispatch(new CreateScriptTestRunCommand($script->id, CreateScriptTestRunData::new([$case])));

        $line = __('scripts.test_panel.line', [
            'name' => __('scripts.test_panel.unknown_runner'),
            'copy' => __('scripts.test_panel.current_script'),
        ]);

        $address = route('scripts.test', ['script' => $script->id]);

        $this->get($address)->assertInertia(function (AssertableInertia $page) use ($line): void {
            $this->app->instance(ActorNameReader::class, Mockery::mock(ActorNameReader::class, ['namesOf' => []]));

            $page->reloadOnly(
                'test',
                fn (AssertableInertia $reload) => $reload->where('test.line', $line)->etc(),
            )->etc();
        });
    }

    public function test_the_main_action_opens_the_test_panel_and_runs_the_tests_once_there_is_a_run(): void
    {
        $script = $this->script();

        $this->get("/scripts/{$script->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('reader.contextMenu.mark', $this->opensMenu(
                static fn (AssertableJson $menu): AssertableJson => $menu
                    ->where('groups.0.items.0.label', __('scripts.actions.test'))
                    ->where('groups.0.items.0.action.page.href', route('scripts.test', $script->id))
            ))
            ->etc());

        $case = [
            'trigger' => 'Journal.Agents.Hooks.PromptSubmitted',
            'situation' => 'a question',
            'actorType' => 'Agent',
            'expected' => 'output',
        ];

        $data = CreateScriptTestRunData::new([$case]);

        $this->dispatch(new CreateScriptTestRunCommand($script->id, $data));

        $this->get("/scripts/{$script->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('reader.contextMenu.mark', $this->opensMenu(
                static fn (AssertableJson $menu): AssertableJson => $menu
                    ->where('groups.0.items.0.label', __('scripts.actions.run_tests'))
                    ->where('groups.0.items.0.action.page.href', route('scripts.test-runs.store', $script->id))
            ))
            ->etc());
    }

    private function script(): ScriptResource
    {
        $this->actor();

        return $this->dispatch(
            new CreateScriptCommand(
                None::create(),
                CreateScriptData::new(
                    name: 'Review',
                    source: "GLOBAL SCOPE Journal.Actors.Scope.Agent\n\nON Journal.Agents.Hooks.PromptSubmitted AS hook\n  SEND \"Read the diff.\"\nEND\n",
                ),
            ),
        );
    }
}
