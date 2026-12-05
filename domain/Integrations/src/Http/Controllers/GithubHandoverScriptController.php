<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Controllers;

use App\Http\Handover\OneTimeCode;
use Domain\Integrations\Http\Support\GithubHandoverScript;
use Domain\Integrations\Models\GithubHandover;
use Illuminate\Http\Response;
use SensitiveParameter;

/**
 * Serves a GitHub handover's script to the holder of its one-time code while the handover waits.
 */
final readonly class GithubHandoverScriptController
{
    public function __invoke(
        #[SensitiveParameter]
        string $code,
        OneTimeCode $codes,
        GithubHandoverScript $script,
    ): Response {
        if (! GithubHandover::isWaitingFor($codes->digestOf($code))) {
            return new Response('', 404, ['Cache-Control' => 'no-store']);
        }

        $text = $script->text($code);

        return new Response($text, headers: [
            'Content-Type' => 'text/plain; charset=utf-8',
            'Cache-Control' => 'no-store',
        ]);
    }
}
