<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Controllers;

use App\Deprecated\Actors\Contracts\CurrentActor;
use Domain\Integrations\Http\Requests\GithubDevicePollRequest;
use Domain\Integrations\Http\Support\GithubDeviceLogin;
use Illuminate\Http\JsonResponse;

/**
 * Ends one GitHub sign-in of the owner's session; another sign-in and an account already connected stay as they are.
 *
 * @deprecated
 */
final readonly class CancelGithubDeviceLoginController
{
    public function __invoke(
        GithubDevicePollRequest $request,
        GithubDeviceLogin $login,
        CurrentActor $actors,
    ): JsonResponse {
        $result = $login->cancel($actors->actor(), $request->attemptId());

        return new JsonResponse($result, headers: ['Cache-Control' => 'no-store']);
    }
}
