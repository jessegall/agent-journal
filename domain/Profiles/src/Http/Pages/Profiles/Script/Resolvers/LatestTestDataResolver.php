<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Pages\Profiles\Script\Resolvers;

use App\Deprecated\Http\Pages\PageDataResolver;
use Domain\Profiles\Http\Requests\Scripts\ProfileScriptRequest;
use Domain\Scripts\Data\ScriptTestSummaryData;
use Domain\Scripts\Resolvers\ScriptTestRunResolver;
use Illuminate\Container\Attributes\Scoped;

/**
 * The newest test run of the page's profile script for the test badge, in one read without its steps or recordings;
 * none before the first run.
 *
 * @extends PageDataResolver<ScriptTestSummaryData|null>
 */
#[Scoped]
final class LatestTestDataResolver extends PageDataResolver
{
    public function __construct(private readonly ProfileScriptRequest $request) {}

    protected function resolveValue(): ScriptTestSummaryData|null
    {
        $profile = $this->request->profileKey();
        $newest = ScriptTestRunResolver::newestFor($profile->key)->resolve();

        return $newest->map(ScriptTestSummaryData::ofRun(...))->getOrElse(null);
    }
}
