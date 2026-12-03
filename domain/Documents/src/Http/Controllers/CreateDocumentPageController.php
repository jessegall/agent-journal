<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Controllers;

use App\Bus\Attributes\Dispatches;
use App\Bus\Contracts\CommandBus;
use App\Projects\Contracts\ProjectDestination;
use App\Records\Contracts\RecordRepository;
use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\Http\Requests\CreateRecordRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

final readonly class CreateDocumentPageController
{
    #[Dispatches(CreateDocumentCommand::class)]
    public function __invoke(
        CreateRecordRequest $request,
        CommandBus $commands,
        RecordRepository $records,
        ProjectDestination $destination,
        Redirector $redirect,
    ): RedirectResponse {
        $about = $request->about($records);
        $ownerKey = $destination->ownerFor($request->chosenProject())->key();

        $created = $commands->run(
            new CreateDocumentCommand(
                $request->title(),
                $request->abstract(),
                $request->body(),
                $ownerKey,
                $about,
            ),
        );

        // The new document opens at its own address beside the list, as a new task opens.
        return $redirect->to(route('documents.document', ['document' => $created->number], false), 303);
    }
}
