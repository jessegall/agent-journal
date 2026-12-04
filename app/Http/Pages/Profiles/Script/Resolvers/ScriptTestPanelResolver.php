<?php

declare(strict_types=1);

namespace App\Http\Pages\Profiles\Script\Resolvers;

use App\Drivers\ScriptTest\ScriptRecordings;
use App\Http\Pages\Resolver;
use App\Http\Requests\Scripts\ProfileScriptRequest;
use App\Scripts\Data\ScriptTestPanelData;
use App\Scripts\Models\ScriptTestRun;

/**
 * @extends Resolver<ScriptTestPanelData>
 */
final class ScriptTestPanelResolver extends Resolver
{
    private const int RUN_LIMIT = 12;

    public function __construct(
        private readonly ScriptRecordings $recordings,
        private readonly ProfileScriptRequest $request,
    ) {}

    public function resolve(): ScriptTestPanelData
    {
        $inputs = $this->recordings->playInputs();
        $recordings = array_map(array_keys(...), $inputs);
        $profile = $this->request->profileKey();
        $runs = ScriptTestRun::resolveRecentOf($profile, self::RUN_LIMIT);

        return ScriptTestPanelData::from(['recordings' => $recordings, 'runs' => $runs, 'hookInputs' => $inputs]);
    }
}
