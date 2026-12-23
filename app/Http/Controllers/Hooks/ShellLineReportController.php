<?php

declare(strict_types=1);

namespace App\Http\Controllers\Hooks;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Shell\Commands\RecordShellSegmentRuns\RecordShellSegmentRunsCommand;
use App\Engine\Shell\Data\RecordShellSegmentRunsData;
use App\Engine\Shell\Segments\ShellSegmentTokenValidator;
use App\Http\Requests\ShellSegmentLineRequest;
use Illuminate\Http\Response;

/**
 * Takes the one report of a shell line: when each of its segments started and stopped, from the machine that runs it.
 */
final readonly class ShellLineReportController
{
    public function __construct(private CommandBus $commands, private ShellSegmentTokenValidator $tokens) {}

    /**
     * Records the report for segments of the run the token names, refusing an unknown token and a report with a segment of
     * another actor.
     */
    public function __invoke(ShellSegmentLineRequest $request): Response
    {
        $data = RecordShellSegmentRunsData::validateAndCreate($request->json()->all());

        if (! $this->tokens->acceptsAll($data->segmentIds(), (string) $request->bearerToken())) {
            return new Response(status: Response::HTTP_UNAUTHORIZED);
        }

        $this->commands->dispatch(new RecordShellSegmentRunsCommand($data));

        return new Response(status: Response::HTTP_NO_CONTENT);
    }
}
