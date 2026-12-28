<?php

declare(strict_types=1);

namespace App\Http\Controllers\Hooks;

use App\Engine\Shell\Data\RecordShellSegmentRunsData;
use App\Engine\Shell\Segments\LineReportRecorder;
use App\Http\Requests\ShellSegmentLineRequest;
use Illuminate\Http\Response;

/**
 * Takes the one report of a shell line: when each of its segments started and stopped, from the machine that runs it.
 */
final readonly class ShellLineReportController
{
    public function __construct(private LineReportRecorder $reports) {}

    /**
     * Records the report for segments of the run the token names, refusing an unknown token and a report with a segment of
     * another actor.
     */
    public function __invoke(ShellSegmentLineRequest $request): Response
    {
        $data = RecordShellSegmentRunsData::validateAndCreate($request->json()->all());

        if (! $this->reports->takes($data, (string) $request->bearerToken())) {
            return new Response(status: Response::HTTP_UNAUTHORIZED);
        }

        return new Response(status: Response::HTTP_NO_CONTENT);
    }
}
