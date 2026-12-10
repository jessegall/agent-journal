<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Pages\Profiles\Script\Resolvers;

use App\Deprecated\Http\Pages\PageDataResolver;
use Domain\Profiles\Http\Requests\Scripts\ProfileScriptRequest;
use Domain\Scripts\Data\ScriptTestRunData;
use Domain\Scripts\Models\ScriptTestRun;
use Domain\Scripts\Resolvers\ScriptTestRunResolver;
use Illuminate\Container\Attributes\Scoped;

/**
 * The newest test runs of the page's profile script with their steps, read when the test controls open.
 *
 * @extends PageDataResolver<list<ScriptTestRunData>>
 */
#[Scoped]
final class ScriptTestRunsDataResolver extends PageDataResolver
{
    private const int RUN_LIMIT = 12;

    public function __construct(private readonly ProfileScriptRequest $request) {}

    /**
     * @return list<ScriptTestRunData>
     */
    protected function resolveValue(): array
    {
        $profile = $this->request->profileKey();
        $runs = ScriptTestRunResolver::recentFor($profile->key, self::RUN_LIMIT)->resolve();

        return array_map($this->runDataOf(...), $runs);
    }

    private function runDataOf(ScriptTestRun $run): ScriptTestRunData
    {
        $resource = $run->asResource();
        $cancel = route('scripts.cancel-test', ['profile' => $resource->sourceKey, 'run' => $resource->id], false);

        return ScriptTestRunData::ofRun($resource, $cancel);
    }
}
