<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Controllers;

use App\Actors\Contracts\CurrentActor;
use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\CommandBus;
use Domain\Integrations\Commands\ConnectGithubAccount\ConnectGithubAccountCommand;
use Domain\Integrations\Dtos\VerifiedCredential;
use Domain\Integrations\Http\Requests\GithubDevicePollRequest;
use Domain\Integrations\Http\Support\GithubDeviceLogin;
use Illuminate\Http\JsonResponse;

/**
 * @deprecated
 */
final readonly class PollGithubDeviceLoginController
{
    #[DispatchesCommand(ConnectGithubAccountCommand::class)]
    public function __invoke(
        GithubDevicePollRequest $request,
        GithubDeviceLogin $login,
        CurrentActor $actors,
        CommandBus $commands,
    ): JsonResponse {
        $result = $login->validate(
            $actors->actor(),
            $request->attemptId(),
            fn (VerifiedCredential $credential) => $commands->run(new ConnectGithubAccountCommand($credential)),
        );

        return new JsonResponse($result, headers: ['Cache-Control' => 'no-store']);
    }
}
