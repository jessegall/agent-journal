<?php

declare(strict_types=1);

namespace App\Http\Controllers\Hooks;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Shell\Commands\UpdateShellSegment\UpdateShellSegmentCommand;
use App\Engine\Shell\Data\UpdateShellSegmentData;
use App\Engine\Shell\Segments\ShellSegmentCache;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Takes the segment wrapper's report that a segment started or stopped, from a container holding its run's token.
 */
final readonly class ShellSegmentController
{
    public function __construct(private CommandBus $commands, private ShellSegmentCache $segments) {}

    /**
     * Records the report for a segment of the run the token names, refusing an unknown token or another actor's
     * segment.
     */
    public function __invoke(Request $request, string $segment): Response
    {
        $run = DriverRun::query()->issuedToken((string) $request->bearerToken())->option();
        $owner = $this->segments->actorOf($segment);
        $isRefused = $run->isEmpty() || $owner->isEmpty() || $owner->get() !== $run->get()->actor_id;

        if ($isRefused) {
            return new Response('', Response::HTTP_UNAUTHORIZED);
        }

        $data = UpdateShellSegmentData::from([...$request->json()->all(), 'at' => microtime(true)]);
        $this->commands->dispatch(new UpdateShellSegmentCommand($segment, $data));

        return new Response('', Response::HTTP_NO_CONTENT);
    }
}
