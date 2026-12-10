<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Bus\Attributes\DispatchesCommand;
use App\Http\Requests\Processes\ReviewRequest;
use App\Http\Responses\Processes\ReviewResponder;
use App\Shell\Commands\ApproveRuleProposal\ApproveRuleProposalCommand;
use Illuminate\Http\RedirectResponse;

/**
 * The owner approves a proposal of the request shown, with its proven reader when it is a check.
 *
 * @deprecated
 */
final readonly class ApproveProposalPageController
{
    #[DispatchesCommand(ApproveRuleProposalCommand::class)]
    public function __invoke(ReviewRequest $form, string $proposal, ReviewResponder $review): RedirectResponse
    {
        return $review->run(new ApproveRuleProposalCommand($proposal, $form->toData()->approval()));
    }
}
