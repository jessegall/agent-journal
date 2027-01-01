<?php

declare(strict_types=1);

namespace Domain\Demos\Http\Controllers;

use App\Engine\Bus\Contracts\CommandBus;
use Domain\Demos\Commands\TakeDemoTicket\TakeDemoTicketCommand;
use Domain\Demos\Http\Requests\DemoDoorOpenRequest;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Spends a one-time code the proxy of the demos brings, and answers with the secret of the cookie it sets.
 */
final readonly class OpenDemoDoorController
{
    public function __construct(private CommandBus $commands) {}

    public function __invoke(DemoDoorOpenRequest $request): JsonResponse
    {
        $grant = $this->commands->dispatch(new TakeDemoTicketCommand(
            $request->string('ticket')->value(),
            $request->string('origin')->value(),
            $request->string('host')->value(),
        ));

        return new JsonResponse(['grant' => $grant->getOrThrow(new NotFoundHttpException())]);
    }
}
