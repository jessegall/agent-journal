<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Bus\Attributes\DispatchesCommand;
use App\Http\Requests\Processes\ReviewRequest;
use App\Http\Responses\Processes\ReviewResponder;
use App\Shell\Commands\CancelRuleProposal\CancelRuleProposalCommand;
use Illuminate\Http\RedirectResponse;

/**
 * @deprecated
 */
final readonly class CancelRuleProposalPageController
{
    #[DispatchesCommand(CancelRuleProposalCommand::class)]
    public function __invoke(ReviewRequest $form, ReviewResponder $review): RedirectResponse
    {
        return $review->run(new CancelRuleProposalCommand((string) $form->route('proposal')));
    }
}
