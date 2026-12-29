<?php

declare(strict_types=1);

namespace Domain\Machines\Http\Controllers;

use Domain\Machines\Contracts\SealedProgramSource;
use Domain\Machines\Http\Requests\ShowMachineProgramRequest;
use Domain\Machines\Models\MachineOffer;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Gives the program a line names, for the system of the machine, while the line lives.
 */
final readonly class ShowMachineProgramController
{
    public function __construct(private SealedProgramSource $programs) {}

    /**
     * The file; missing once the line ended or the journal holds another version than the script names.
     */
    public function __invoke(ShowMachineProgramRequest $request): BinaryFileResponse
    {
        $system = $request->system();
        $offer = MachineOffer::query()->open()->findOrFail($request->number());

        foreach ($this->programs->sealed() as $program) {
            if ($program->version === $offer->program_version) {
                return new BinaryFileResponse($program->fileOf($system));
            }
        }

        abort(404);
    }
}
