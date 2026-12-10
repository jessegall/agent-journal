<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Projects;

use App\Deprecated\Http\Handover\ScriptLine;
use App\Deprecated\Projects\Models\ProjectExportAttempt;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Routing\UrlGenerator;
use Illuminate\Http\JsonResponse;

/**
 * The one-time command that reports a folder, answered to the browser that asked for it alone and never stored: the
 * Projects dialog and the setup both hand it out this way.
 *
 * @deprecated
 */
final readonly class IssuedCommandLine
{
    public function __construct(private UrlGenerator $urls) {}

    public function responseFor(string $code, string $attemptId): JsonResponse
    {
        $scriptAddress = $this->urls->route('connections.projects.folder-script', ['code' => $code]);
        $expiresAt = CarbonImmutable::now()->addMinutes(ProjectExportAttempt::MINUTE_LIMIT)->toIso8601String();
        $codeLine = ScriptLine::for($scriptAddress);

        return new JsonResponse(
            ['attemptId' => $attemptId, 'codeLine' => $codeLine, 'expiresAt' => $expiresAt],
            headers: ['Cache-Control' => 'no-store', 'Pragma' => 'no-cache'],
        );
    }
}
