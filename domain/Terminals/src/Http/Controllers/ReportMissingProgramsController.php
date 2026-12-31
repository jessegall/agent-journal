<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Controllers;

use Domain\Projects\Contracts\ProjectsApi;
use Domain\Terminals\Http\Requests\ReportMissingProgramsRequest;
use Illuminate\Http\Response;

/**
 * Takes the launcher's word that the machine of a linked folder has no program to run, so the journal shows how to get
 * one.
 */
final readonly class ReportMissingProgramsController
{
    public function __construct(private ProjectsApi $projects) {}

    /**
     * Notes it on the project of the folder's key.
     */
    public function __invoke(ReportMissingProgramsRequest $request): Response
    {
        $this->projects->noteMissingPrograms($request->project()->id);

        return new Response(status: Response::HTTP_NO_CONTENT);
    }
}
