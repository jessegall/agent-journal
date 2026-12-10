<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\CommandBus;
use App\Http\Requests\Processes\IssueEvidencePermitRequest;
use App\Http\Responses\PageActionResponder;
use App\Projects\Contracts\CurrentProject;
use App\Shell\Commands\IssueEvidencePermit\IssueEvidencePermitCommand;
use Illuminate\Http\RedirectResponse;

/**
 * @deprecated
 */
final readonly class IssueEvidencePermitPageController
{
    #[DispatchesCommand(IssueEvidencePermitCommand::class)]
    public function __invoke(
        IssueEvidencePermitRequest $form,
        CommandBus $commands,
        PageActionResponder $responses,
        CurrentProject $projects,
    ): RedirectResponse {
        $selectionKey = $projects->selection()->key();
        $permit = $commands->run($form->command($selectionKey))->get();

        return $responses->backWith('evidencePermit', $permit->id);
    }
}
