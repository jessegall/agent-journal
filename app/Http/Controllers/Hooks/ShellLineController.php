<?php

declare(strict_types=1);

namespace App\Http\Controllers\Hooks;

use App\Engine\Shell\Segments\ShellSegmentCache;
use App\Http\Middleware\ActAsDriverRun;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Gives the journal's shell in an agent's container the line to run for a command: the line the journal rewrote it
 * to when the agent requested to run it, or the command itself.
 */
final readonly class ShellLineController
{
    public function __construct(private ShellSegmentCache $segments) {}

    /**
     * The line to run for the command, for the run that sends the request.
     */
    public function __invoke(Request $request): Response
    {
        $run = ActAsDriverRun::runOf($request);
        $command = $request->json()->getString('command');
        $line = $this->segments->lineOf($run->actor_id, $command)->getOrElse($command);

        return new Response($line, Response::HTTP_OK, ['Content-Type' => 'text/plain']);
    }
}
