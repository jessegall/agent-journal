<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Bus\Attributes\DispatchesCommand;
use App\Http\Requests\Processes\ReviewRequest;
use App\Http\Responses\Processes\ReviewResponder;
use App\Shell\Commands\RefuseRuleProposal\RefuseRuleProposalCommand;
use Illuminate\Http\RedirectResponse;

/**
 * The owner rejects a proposal of the request shown, with the reason its author is told.
 *
 * @deprecated
 */
final readonly class RefuseProposalPageController
{
    #[DispatchesCommand(RefuseRuleProposalCommand::class)]
    public function __invoke(ReviewRequest $form, string $proposal, ReviewResponder $review): RedirectResponse
    {
        return $review->run(new RefuseRuleProposalCommand($proposal, $form->toData()->reason));
    }
}
