<?php

declare(strict_types=1);

namespace App\Http\Controllers\Connections;

use App\Http\Projects\FolderReportScript;
use App\Http\Responses\PlainTextResponse;
use Illuminate\Http\Response;
use SensitiveParameter;

/**
 * Serves the folder script named by its one-time code, while a live request waits on that code; any other name is
 * not found, so only the holder of the code can fetch it.
 *
 * @deprecated
 */
final readonly class FolderReportScriptController
{
    public function __invoke(#[SensitiveParameter] string $code, FolderReportScript $script): Response
    {
        return new PlainTextResponse($script->text($code));
    }
}
