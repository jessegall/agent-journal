<?php

declare(strict_types=1);

namespace App\Http\Controllers\Sharing;

use App\Http\Responses\PlainTextResponse;
use App\Sharing\Support\ProbeChallengeIssuer;
use Illuminate\Http\Response;

/**
 * Answers a gateway's health probe on the share listener: the challenge itself, once, when it was issued.
 *
 * @deprecated
 */
final readonly class ProbeChallengeController
{
    public function __invoke(string $challenge, ProbeChallengeIssuer $challenges): Response
    {
        return new PlainTextResponse($challenges->confirm($challenge));
    }
}
