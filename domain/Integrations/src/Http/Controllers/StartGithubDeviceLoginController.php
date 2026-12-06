<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Controllers;

use Domain\Integrations\Http\Support\GithubDeviceLogin;
use Illuminate\Http\JsonResponse;

final readonly class StartGithubDeviceLoginController
{
    public function __invoke(GithubDeviceLogin $login): JsonResponse
    {
        return new JsonResponse($login->begin(), headers: ['Cache-Control' => 'no-store']);
    }
}
