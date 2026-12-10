<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Controllers;

use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\CommandBus;
use Domain\Documents\Commands\CreateReport\CreateReportCommand;
use Domain\Documents\Http\Requests\CreateRecordRequest;
use Domain\Documents\Http\Resolvers\ReportProjectResolver;
use Domain\Documents\Http\Resolvers\SubjectRecordsResolver;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

/**
 * @deprecated
 */
final readonly class CreateReportPageController
{
    #[DispatchesCommand(CreateReportCommand::class)]
    public function __invoke(
        CreateRecordRequest $request,
        CommandBus $commands,
        SubjectRecordsResolver $subjects,
        ReportProjectResolver $project,
        Redirector $redirect,
    ): RedirectResponse {
        $projectId = $project->resolve();

        $created = $commands->run(
            new CreateReportCommand(
                title: $request->title(),
                abstract: $request->abstract(),
                body: $request->body(),
                projectId: $projectId,
                relatedRecords: $subjects->resolve(),
            ),
        )->get();

        // The new report opens at its own address beside the list, as a new task opens.
        return $redirect->to(route('documents.report', ['report' => $created->number], false), 303);
    }
}
