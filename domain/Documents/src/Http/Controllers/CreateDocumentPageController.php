<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Controllers;

use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\CommandBus;
use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\Http\Requests\CreateRecordRequest;
use Domain\Documents\Http\Resolvers\DocumentOwnerResolver;
use Domain\Documents\Http\Resolvers\SubjectRecordsResolver;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

/**
 * @deprecated
 */
final readonly class CreateDocumentPageController
{
    #[DispatchesCommand(CreateDocumentCommand::class)]
    public function __invoke(
        CreateRecordRequest $request,
        CommandBus $commands,
        SubjectRecordsResolver $subjects,
        DocumentOwnerResolver $owner,
        Redirector $redirect,
    ): RedirectResponse {
        $ownerKey = $owner->resolve()->key();

        $created = $commands->run(
            new CreateDocumentCommand(
                $request->title(),
                $request->abstract(),
                $request->body(),
                $ownerKey,
                $subjects->resolve(),
            ),
        )->get();

        // The new document opens at its own address beside the list, as a new task opens.
        return $redirect->to(route('documents.document', ['document' => $created->number], false), 303);
    }
}
