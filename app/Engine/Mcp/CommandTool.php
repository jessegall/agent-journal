<?php

declare(strict_types=1);

namespace App\Engine\Mcp;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Command;
use App\Engine\Bus\Contracts\CommandBus;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Tool;

/**
 * An MCP tool of a rebuilt domain: it runs one command as the current actor and answers with what the command gave
 * back. A tool names itself <subject>_<verb> and builds its command from the request.
 */
abstract class CommandTool extends Tool
{
    final public function handle(Request $request, CurrentActor $current, CommandBus $commands): Response
    {
        $command = $this->commandFor($request, $current->actor());
        $result = $commands->dispatch($command);

        return Response::json($result);
    }

    abstract protected function commandFor(Request $request, Actor $actor): Command;
}
