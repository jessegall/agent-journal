<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Controllers;

use App\Deprecated\Bus\Attributes\DispatchesCommand;
use App\Deprecated\Http\Requests\Processes\ReviewRequest;
use App\Deprecated\Http\Responses\Processes\ReviewResponder;
use App\Deprecated\Shell\Commands\ApproveRuleProposal\ApproveRuleProposalCommand;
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
