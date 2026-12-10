<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Controllers;

use App\Deprecated\Actors\Contracts\CurrentActor;
use Domain\Integrations\Http\Support\GithubDeviceLogin;
use Illuminate\Http\JsonResponse;

/**
 * @deprecated
 */
final readonly class StartGithubDeviceLoginController
{
    public function __invoke(GithubDeviceLogin $login, CurrentActor $actors): JsonResponse
    {
        return new JsonResponse($login->begin($actors->actor()), headers: ['Cache-Control' => 'no-store']);
    }
}
