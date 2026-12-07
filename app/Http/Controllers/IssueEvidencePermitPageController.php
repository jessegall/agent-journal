<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\CommandBus;
use App\Http\Requests\Processes\IssueEvidencePermitRequest;
use App\Http\Responses\PageActionResponder;
use App\Shell\Commands\IssueEvidencePermit\IssueEvidencePermitCommand;
use Illuminate\Http\RedirectResponse;

final readonly class IssueEvidencePermitPageController
{
    #[DispatchesCommand(IssueEvidencePermitCommand::class)]
    public function __invoke(IssueEvidencePermitRequest $form, CommandBus $commands, PageActionResponder $responses): RedirectResponse
    {
        $permit = $commands->run($form->command())->get();

        return $responses->backWith('evidencePermit', $permit->id);
    }
}
