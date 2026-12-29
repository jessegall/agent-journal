<?php

declare(strict_types=1);

namespace Domain\Machines\Http\Controllers;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Options\Some;
use Domain\Machines\Commands\EnrollMachine\EnrollMachineCommand;
use Domain\Machines\Commands\HearConnectionService\HearConnectionServiceCommand;
use Domain\Machines\Commands\RecordMachineConnection\RecordMachineConnectionCommand;
use Domain\Machines\Commands\RecordMachineGone\RecordMachineGoneCommand;
use Domain\Machines\Commands\RecordMachineRoom\RecordMachineRoomCommand;
use Domain\Machines\Commands\RecordMachineTwice\RecordMachineTwiceCommand;
use Domain\Machines\Enums\EnrollOutcome;
use Domain\Machines\Enums\ServiceReportType;
use Domain\Machines\Http\Requests\RecordServiceReportRequest;
use Domain\Machines\Models\MachineKeys;
use Illuminate\Http\JsonResponse;

/**
 * Takes what the connection service reports and answers with the revision the journal is at.
 */
final readonly class RecordServiceReportController
{
    public function __construct(private CommandBus $commands) {}

    /**
     * The revision; 404 for a machine or line the journal does not know, 409 for a line that has another key.
     */
    public function __invoke(RecordServiceReportRequest $request): JsonResponse
    {
        $this->commands->dispatch(new HearConnectionServiceCommand());

        $status = $this->record($request);
        $revision = MachineKeys::kept()->map(static fn (MachineKeys $keys): int => $keys->revision)->getOrElse(0);

        return new JsonResponse(['revision' => $revision], $status);
    }

    /**
     * Records the report and gives the status it is answered with.
     */
    private function record(RecordServiceReportRequest $request): int
    {
        $machineId = new Some($request->machine());

        $isKnown = match ($request->type()) {
            ServiceReportType::Enrolled, ServiceReportType::Alive => true,
            ServiceReportType::Connected => $this->commands->dispatch(
                new RecordMachineConnectionCommand($machineId, $request->connection()),
            ),
            ServiceReportType::Event => $this->commands->dispatch(
                new RecordMachineRoomCommand($machineId, $request->room()),
            ),
            ServiceReportType::Twice => $this->commands->dispatch(
                new RecordMachineTwiceCommand($machineId, $request->second()),
            ),
            ServiceReportType::Gone => $this->commands->dispatch(
                new RecordMachineGoneCommand($request->at(), $machineId),
            ),
        };

        if ($request->type()->is(ServiceReportType::Enrolled)) {
            return $this->enroll($request);
        }

        if ($isKnown) {
            return JsonResponse::HTTP_OK;
        }

        return JsonResponse::HTTP_NOT_FOUND;
    }

    /**
     * Puts the request on its line.
     */
    private function enroll(RecordServiceReportRequest $request): int
    {
        $offerId = new Some($request->meeting());
        $outcome = $this->commands->dispatch(new EnrollMachineCommand($offerId, $request->enrollment()));

        return match ($outcome) {
            EnrollOutcome::Taken => JsonResponse::HTTP_OK,
            EnrollOutcome::LineTaken => JsonResponse::HTTP_CONFLICT,
            EnrollOutcome::NoLine => JsonResponse::HTTP_NOT_FOUND,
        };
    }
}
