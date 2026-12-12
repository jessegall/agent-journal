<?php

declare(strict_types=1);

namespace Domain\Scripts\Http\Resolvers;

use App\Engine\Actors\ActorNameReader;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Scripts\Data\ScriptTestPanelData;
use Domain\Scripts\Http\Requests\ScriptTestRunRequest;
use Domain\Scripts\Models\ScriptTestRun;
use Override;

/**
 * The test run the editor shows, with the runs to choose from; null while the script has none.
 *
 * @implements PageResolver<ScriptTestPanelData|null>
 */
final readonly class ScriptTestPanelDataResolver implements PageResolver
{
    /**
     * The most test runs to choose from.
     */
    private const int RUNS_LIMIT = 20;

    public function __construct(private ScriptTestRunRequest $request, private ActorNameReader $names) {}

    /**
     * The Test tab's content.
     */
    #[Override]
    public function resolve(): ScriptTestPanelData|null
    {
        return $this->request->testRun()->map($this->panelOf(...))->getOrElse(null);
    }

    /**
     * The test run as the tab shows it.
     */
    private function panelOf(ScriptTestRun $run): ScriptTestPanelData
    {
        $total = count($run->results);
        $passed = $run->asResource()->passed;
        $failed = $total - $passed;

        return ScriptTestPanelData::from([
            'runId' => $run->id,
            'title' => "Test run {$run->number}",
            'line' => $this->lineOf($run),
            'passedLabel' => "{$passed} passed",
            'failedLabel' => $failed === 0 ? '' : "{$failed} failed",
            'runs' => $run->root->testRuns()->newestFirst()->limit(self::RUNS_LIMIT)->get()->all(),
            'items' => $run->results->items(),
            'repeatHref' => route('scripts.test-runs.store', ['script' => $run->script_id, 'testRun' => $run->id]),
        ]);
    }

    /**
     * Who ran the test and whether the working copy is still the one it ran.
     */
    private function lineOf(ScriptTestRun $run): string
    {
        $name = $this->names->namesOf([$run->actor_id])[$run->actor_id] ?? 'Someone';
        $copy = $run->source === $run->root->workingCopy() ? 'the script as it is now' : 'an earlier version of the script';

        return "Run by {$name} on {$copy}";
    }
}
