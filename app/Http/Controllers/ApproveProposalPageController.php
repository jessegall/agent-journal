<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Bus\Attributes\Dispatches;
use App\Http\Attributes\RefreshesAppContext;
use App\Http\Requests\Processes\ReviewRequest;
use App\Http\Responses\Processes\ReviewResponses;
use App\Shell\Commands\ApproveRuleProposal\ApproveRuleProposalCommand;
use Illuminate\Http\RedirectResponse;

/**
 * The owner approves a proposal of the request shown, with its proven reader when it is a check.
 */
#[RefreshesAppContext]
final readonly class ApproveProposalPageController
{
    #[Dispatches(ApproveRuleProposalCommand::class)]
    public function __invoke(ReviewRequest $form, string $proposal, ReviewResponses $review): RedirectResponse
    {
        return $review->run(new ApproveRuleProposalCommand($proposal, $form->toData()->approval()));
    }
}
