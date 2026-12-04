<?php

declare(strict_types=1);

namespace App\Http\Pages\ProfileScript\Resolvers;

use App\Drivers\ScriptTest\ScriptRecordings;
use App\Http\Pages\Resolver;
use App\Http\Requests\Scripts\ProfileScriptRequest;
use App\Scripts\Data\ScriptTestPanelData;
use App\Scripts\Models\ScriptTestRun;

/** @extends Resolver<ScriptTestPanelData> */
final class ScriptTestPanelResolver extends Resolver
{
    private const int RUN_LIMIT = 12;

    public function __construct(
        private readonly ScriptRecordings $recordings,
        private readonly ProfileScriptRequest $request,
    ) {}

    public function resolve(): ScriptTestPanelData
    {
        $recordings = $this->recordings->names();
        $profile = $this->request->profileKey();
        $runs = ScriptTestRun::resolveRecentOf($profile, self::RUN_LIMIT);

        return new ScriptTestPanelData($recordings, $runs);
    }
}
