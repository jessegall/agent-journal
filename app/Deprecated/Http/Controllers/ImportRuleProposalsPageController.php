<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Controllers;

use App\Deprecated\Bus\Attributes\DispatchesCommand;
use App\Deprecated\Http\Requests\Processes\ImportRuleProposalsRequest;
use App\Deprecated\Http\Responses\Processes\ReviewResponder;
use App\Deprecated\Projects\Contracts\CurrentProject;
use App\Deprecated\Shell\Commands\ImportRuleProposals\ImportRuleProposalsCommand;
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
