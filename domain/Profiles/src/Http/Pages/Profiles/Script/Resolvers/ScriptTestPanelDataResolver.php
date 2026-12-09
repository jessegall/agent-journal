<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Pages\Profiles\Script\Resolvers;

use App\Http\Pages\PageDataResolver;
use Domain\Profiles\Http\Requests\Scripts\ProfileScriptRequest;
use Domain\Scripts\Data\ScriptTestPanelData;
use Domain\Scripts\Data\ScriptTestRunData;
use Domain\Scripts\Drivers\ScriptTest\ScriptRecordingStore;
use Domain\Scripts\Models\ScriptTestRun;
use Domain\Scripts\Resolvers\ScriptTestRunResolver;
use Illuminate\Container\Attributes\Scoped;

/**
 * @extends PageDataResolver<ScriptTestPanelData>
 */
#[Scoped]
final class ScriptTestPanelDataResolver extends PageDataResolver
{
    private const int RUN_LIMIT = 12;

    public function __construct(
        private readonly ScriptRecordingStore $recordings,
        private readonly ProfileScriptRequest $request,
    ) {}

    protected function resolveValue(): ScriptTestPanelData
    {
        $inputs = $this->recordings->playInputs();
        $recordings = array_map(array_keys(...), $inputs);
        $profile = $this->request->profileKey();
        $runs = ScriptTestRunResolver::recentFor($profile->key, self::RUN_LIMIT)->resolve();

        $panelRuns = array_map($this->panelRunOf(...), $runs);

        return ScriptTestPanelData::from([
            'recordings' => $recordings,
            'runs' => $panelRuns,
            'hookInputs' => $inputs,
        ]);
    }

    private function panelRunOf(ScriptTestRun $run): ScriptTestRunData
    {
        $run->loadMissing('steps');
        $resource = $run->asResource();
        $cancel = route('scripts.cancel-test', ['profile' => $resource->sourceKey, 'run' => $resource->id], false);

        return ScriptTestRunData::ofRun($resource, $cancel);
    }
}
