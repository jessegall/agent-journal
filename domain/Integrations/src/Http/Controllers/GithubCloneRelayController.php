<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Controllers;

use Domain\Integrations\Http\Support\GithubCloneRelay;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The relay a clone reads its repository through: with the one-clone credential of a running clone it passes the two
 * Git reads to GitHub with the owner's token and streams GitHub's answer back; anything else is refused.
 *
 * @deprecated
 */
final readonly class GithubCloneRelayController
{
    public function __construct(private GithubCloneRelay $relay) {}

    public function advertisement(Request $request, string $import): StreamedResponse
    {
        return $this->relay->advertisement($request, $import);
    }

    public function pack(Request $request, string $import): StreamedResponse
    {
        return $this->relay->pack($request, $import);
    }
}
