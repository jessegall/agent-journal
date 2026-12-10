<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Controllers;

use App\Deprecated\Http\Responses\PlainTextResponse;
use Domain\Integrations\Http\Support\GithubHandoverScript;
use Illuminate\Http\Response;
use SensitiveParameter;

/**
 * Serves a GitHub handover's script to the holder of its one-time code while the handover waits.
 *
 * @deprecated
 */
final readonly class GithubHandoverScriptController
{
    public function __invoke(#[SensitiveParameter] string $code, GithubHandoverScript $script): Response
    {
        return new PlainTextResponse($script->text($code));
    }
}
