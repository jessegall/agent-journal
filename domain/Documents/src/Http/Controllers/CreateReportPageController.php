<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Controllers;

use App\Bus\Attributes\Dispatches;
use App\Bus\Contracts\CommandBus;
use App\Projects\Contracts\ProjectDestination;
use App\Records\Contracts\RecordRepository;
use Domain\Documents\Commands\CreateReport\CreateReportCommand;
use Domain\Documents\Http\Requests\CreateRecordRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

final readonly class CreateReportPageController
{
    #[Dispatches(CreateReportCommand::class)]
    public function __invoke(
        CreateRecordRequest $request,
        CommandBus $commands,
        RecordRepository $records,
        ProjectDestination $destination,
        Redirector $redirect,
    ): RedirectResponse {
        $project = $destination->projectFor($request->chosenProject());
        $about = $request->about($records);

        $created = $commands->run(
            new CreateReportCommand(
                $request->title(),
                $request->abstract(),
                $request->body(),
                $project,
                $about,
            ),
        );

        // The new report opens at its own address beside the list, as a new task opens.
        return $redirect->to(route('documents.report', ['report' => $created->number], false), 303);
    }
}
