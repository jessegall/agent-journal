<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Controllers;

use Domain\Machines\Contracts\SealedProgramSource;
use Domain\Terminals\Http\Requests\ShowFilesProgramRequest;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Gives a terminal the sealed program that reads a linked folder.
 */
final readonly class ShowFilesProgramController
{
    public function __construct(private SealedProgramSource $programs) {}

    /**
     * The file for the system; missing while the journal has no release whose seal holds.
     */
    public function __invoke(ShowFilesProgramRequest $request): BinaryFileResponse
    {
        $system = $request->system();

        foreach ($this->programs->sealed() as $program) {
            return new BinaryFileResponse($program->fileOf($system));
        }

        abort(404);
    }
}
