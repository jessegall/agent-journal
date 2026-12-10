<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Bus\Attributes\DispatchesCommand;
use App\Http\Requests\Processes\ImportRuleProposalsRequest;
use App\Http\Responses\Processes\ReviewResponder;
use App\Projects\Contracts\CurrentProject;
use App\Shell\Commands\ImportRuleProposals\ImportRuleProposalsCommand;
use Illuminate\Http\RedirectResponse;

/**
 * @deprecated
 */
final readonly class ImportRuleProposalsPageController
{
    #[DispatchesCommand(ImportRuleProposalsCommand::class)]
    public function __invoke(ImportRuleProposalsRequest $form, ReviewResponder $review, CurrentProject $projects): RedirectResponse
    {
        return $review->run(new ImportRuleProposalsCommand($form->declarations(), $projects->selection()->key()));
    }
}
