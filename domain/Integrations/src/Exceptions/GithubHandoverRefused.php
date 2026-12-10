<?php

declare(strict_types=1);

namespace Domain\Integrations\Exceptions;

use App\Deprecated\Bus\Contracts\CommandRefusal;
use App\Deprecated\Http\Responses\PlainTextResponse;
use Illuminate\Http\Response;
use RuntimeException;

/**
 * A GitHub CLI handover that cannot go on: no live handover waits for its one-time code.
 *
 * @deprecated
 */
final class GithubHandoverRefused extends RuntimeException implements CommandRefusal
{
    public static function codeUnknown(): self
    {
        return new self('This line is no longer valid: return to the journal and get a new line.');
    }

    /**
     * The handover's script on the owner's machine prints the refusal as it reads.
     */
    public function render(): Response
    {
        return new PlainTextResponse($this->getMessage(), Response::HTTP_UNAUTHORIZED);
    }
}
