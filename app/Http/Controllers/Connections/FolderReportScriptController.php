<?php

declare(strict_types=1);

namespace App\Http\Controllers\Connections;

use App\Projects\Models\ProjectExportAttempt;
use App\Projects\Support\FolderReportCode;
use App\Projects\Support\FolderReportScript;
use Illuminate\Http\Response;
use SensitiveParameter;

/**
 * Serves the folder script named by its one-time code, while a live request waits on that code; any other name is
 * not found, so only the holder of the code can fetch it.
 */
final readonly class FolderReportScriptController
{
    public function __invoke(
        #[SensitiveParameter]
        string $code,
        FolderReportCode $codes,
        FolderReportScript $script,
    ): Response {
        if (! ProjectExportAttempt::isWaitingFor($codes->digestOf($code))) {
            return new Response('', 404, ['Cache-Control' => 'no-store']);
        }

        $text = $script->text($code);

        $headers = [
            'Content-Type' => 'text/plain; charset=utf-8',
            'Cache-Control' => 'no-store',
        ];

        return new Response($text, headers: $headers);
    }
}
