<?php

declare(strict_types=1);

namespace App\Http\Controllers\Hooks;

use App\Engine\Options\Option;
use App\Engine\Sessions\CallerResolver;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Shell\Segments\ShellSegmentCache;
use App\Http\Middleware\ActAsDriverRun;
use App\Http\Requests\ShellLineStoreRequest;
use Illuminate\Http\Response;

/**
 * Gives the journal's shell in an agent's container the line to run for a command: the line the journal rewrote it
 * to when the agent requested to run it, or the command itself.
 */
final readonly class ShellLineController
{
    public function __construct(private ShellSegmentCache $segments, private CallerResolver $callers) {}

    /**
     * The line to run for the command, for the agent or the subagent of the run that runs it; the command as it is when
     * nobody can say whose it is.
     */
    public function __invoke(ShellLineStoreRequest $request): Response
    {
        $run = ActAsDriverRun::runOf($request);
        $command = $request->json()->getString('command');
        $line = $this->callers->runOfCommand($run, $command)
            ->flatMap(fn (DriverRun $own): Option => $this->segments->lineOf($own->actor_id, $command))
            ->getOrElse($command);

        return new Response($line, Response::HTTP_OK, ['Content-Type' => 'text/plain']);
    }
}
