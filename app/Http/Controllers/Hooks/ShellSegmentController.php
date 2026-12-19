<?php

declare(strict_types=1);

namespace App\Http\Controllers\Hooks;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Shell\Commands\RecordShellSegmentSignal\RecordShellSegmentSignalCommand;
use App\Engine\Shell\Data\RecordShellSegmentSignalData;
use App\Engine\Shell\Segments\ShellSegmentCache;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Takes the segment wrapper's report that a segment started or stopped, from a container holding its run's token.
 */
final readonly class ShellSegmentController
{
    public function __construct(
        private CommandBus $commands,
        private ShellSegmentCache $segments,
        private DriverRunStore $runs,
    ) {}

    /**
     * Records the report for a segment of the run the token names, or of the background process it was made for,
     * refusing an unknown token or another actor's segment.
     */
    public function __invoke(Request $request, string $segment): Response
    {
        $token = (string) $request->bearerToken();

        if (! $this->isAllowedToReport($segment, $token)) {
            return new Response(status: Response::HTTP_UNAUTHORIZED);
        }

        $values = [
            'at' => microtime(true),
            ...$request->json()->all(),
        ];

        $data = RecordShellSegmentSignalData::validateAndCreate($values);

        $this->commands->dispatch(new RecordShellSegmentSignalCommand($segment, $data));

        return new Response(status: Response::HTTP_NO_CONTENT);
    }

    /**
     * Whether the token was made for the segment itself, or for a run of its owner.
     */
    private function isAllowedToReport(string $segment, string $token): bool
    {
        return $this->segments->acceptsToken($segment, $token) || $this->isFromRunOfOwner($segment, $token);
    }

    /**
     * Whether the token names a run of the actor whose tool call holds the segment.
     */
    private function isFromRunOfOwner(string $segment, string $token): bool
    {
        $run = $this->runs->runWithToken($token);
        $owner = $this->segments->actorOf($segment);

        return $run->isDefined() && $owner->isDefined() && $owner->get() === $run->get()->actor_id;
    }
}
