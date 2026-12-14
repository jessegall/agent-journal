<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Controllers;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Engine\Sessions\Models\DriverRun;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Ends the run of a terminal chat when its program closes: the run the token was made for and no other, also when it
 * already ended.
 */
final readonly class EndTerminalChatController
{
    public function __construct(private CommandBus $commands) {}

    /**
     * No content once the run has ended; an unknown token is refused.
     */
    public function __invoke(Request $request): Response
    {
        $token = (string) $request->bearerToken();

        foreach (DriverRun::query()->issuedToken($token)->option() as $run) {
            $this->endIfOpen($run);

            return new Response(status: Response::HTTP_NO_CONTENT);
        }

        return new Response(status: Response::HTTP_UNAUTHORIZED);
    }

    /**
     * Ends the run unless it ended already.
     */
    private function endIfOpen(DriverRun $run): void
    {
        if ($run->is_ended) {
            return;
        }

        $this->commands->dispatch(new EndDriverRunCommand($run->id));
    }
}
