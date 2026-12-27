<?php

declare(strict_types=1);

namespace Domain\Scripts\Http\Resolvers;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use App\Http\Pages\Contracts\PageResolver;
use App\Http\Pages\Contracts\PlacedResolver;
use Domain\Scripts\Data\ScriptTestPanelData;
use Domain\Scripts\Http\Requests\ScriptRunSelectionRequest;
use Domain\Scripts\Models\Script;
use Domain\Scripts\Models\ScriptTestRun;
use Override;

/**
 * The test run the editor shows, with the runs to choose from; null while the script has none.
 *
 * @implements PageResolver<Option<ScriptTestPanelData>>
 */
final readonly class ScriptTestPanelDataResolver implements PageResolver, PlacedResolver
{
    /**
     * The most test runs to choose from.
     */
    private const int RUNS_LIMIT = 20;

    public function __construct(private ScriptRunSelectionRequest $request, private ActorNameReader $names) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function place(): RecordReference
    {
        return RecordReference::to(Script::class, $this->request->recordId());
    }

    /**
     * The Test tab's content; none without a test run.
     *
     * @return Option<ScriptTestPanelData>
     */
    #[Override]
    public function resolve(): Option
    {
        return $this->request->testRun()->map($this->panelOf(...));
    }

    /**
     * The test run as the tab shows it.
     */
    private function panelOf(ScriptTestRun $run): ScriptTestPanelData
    {
        $total = count($run->results);
        $passed = $run->asResource()->passed;

        return ScriptTestPanelData::from([
            'runId' => $run->id,
            'title' => __('scripts.test_panel.panel_of.title', ['number' => $run->number]),
            'line' => $this->lineOf($run),
            'passed' => $passed,
            'failed' => $total - $passed,
            'runs' => $run->root->testRuns()->newestFirst()->limit(self::RUNS_LIMIT)->get()->all(),
            'items' => $run->results->items(),
            'repeatHref' => route('scripts.test-runs.store', [
                'script' => $run->script_id,
                'testRun' => $run->id,
            ]),
        ]);
    }

    /**
     * Who ran the test and whether the working copy is still the one it ran.
     */
    private function lineOf(ScriptTestRun $run): string
    {
        $name = $this->names->namesOf([$run->actor_id])[$run->actor_id] ?? __('scripts.test_panel.unknown_runner');
        $copy = __('scripts.test_panel.line_of.copy.an_earlier_version');

        if ($run->source === $run->root->source) {
            $copy = __('scripts.test_panel.line_of.copy.the_script_as');
        }

        return __('scripts.test_panel.line_of', [
            'name' => $name,
            'copy' => $copy,
        ]);
    }
}
