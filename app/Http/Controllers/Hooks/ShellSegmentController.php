<?php

declare(strict_types=1);

namespace App\Http\Controllers\Hooks;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Shell\Commands\RecordShellSegmentSignal\RecordShellSegmentSignalCommand;
use App\Engine\Shell\Data\RecordShellSegmentSignalData;
use App\Engine\Shell\Segments\ShellSegmentTokenValidator;
use App\Http\Requests\ShellSegmentStoreRequest;
use Illuminate\Http\Response;

/**
 * Takes the segment wrapper's report that a segment started or stopped, from a container holding its run's token.
 */
final readonly class ShellSegmentController
{
    public function __construct(
        private CommandBus $commands,
        private ShellSegmentTokenValidator $tokens,
    ) {}

    /**
     * Records the report for a segment of the run the token names, or of the background process it was made for,
     * refusing an unknown token or another actor's segment.
     */
    public function __invoke(ShellSegmentStoreRequest $request, string $segment): Response
    {
        $token = (string) $request->bearerToken();

        if (! $this->tokens->accepts($segment, $token)) {
            return new Response(status: Response::HTTP_UNAUTHORIZED);
        }

        $values = [
            'at' => microtime(true),
            ...$request->only(['signal', 'exitCode', 'at']),
        ];

        $data = RecordShellSegmentSignalData::validateAndCreate($values);

        $this->commands->dispatch(new RecordShellSegmentSignalCommand($segment, $data));

        return new Response(status: Response::HTTP_NO_CONTENT);
    }
}
