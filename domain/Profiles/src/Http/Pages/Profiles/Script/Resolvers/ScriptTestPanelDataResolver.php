<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Pages\Profiles\Script\Resolvers;

use App\Http\Pages\PageDataResolver;
use Domain\Profiles\Http\Requests\Scripts\ProfileScriptRequest;
use Domain\Scripts\Data\ScriptTestPanelData;
use Domain\Scripts\Drivers\ScriptTest\ScriptRecordingStore;
use Domain\Scripts\Models\ScriptTestRun;
use Domain\Scripts\Resolvers\ScriptTestRunResolver;
use Domain\Scripts\Resources\ScriptTestRunResource;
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

        $runResources = array_map($this->resource(...), $runs);

        return ScriptTestPanelData::from([
            'recordings' => $recordings,
            'runs' => $runResources,
            'hookInputs' => $inputs,
        ]);
    }

    private function resource(ScriptTestRun $run): ScriptTestRunResource
    {
        $cancel = route('scripts.cancel-test', ['profile' => $run->source_key, 'run' => $run->id], false);

        return $run->asResource($cancel);
    }
}
