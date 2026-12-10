<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Controllers;

use App\Deprecated\Bus\Attributes\DispatchesCommand;
use App\Deprecated\Bus\Contracts\CommandBus;
use App\Deprecated\Http\Requests\Processes\IssueEvidencePermitRequest;
use App\Deprecated\Http\Responses\PageActionResponder;
use App\Deprecated\Projects\Contracts\CurrentProject;
use App\Deprecated\Shell\Commands\IssueEvidencePermit\IssueEvidencePermitCommand;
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
