<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Controllers;

use App\Deprecated\Bus\Attributes\DispatchesCommand;
use App\Deprecated\Http\Requests\Processes\ReviewRequest;
use App\Deprecated\Http\Responses\Processes\ReviewResponder;
use App\Deprecated\Shell\Commands\CancelRuleProposal\CancelRuleProposalCommand;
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
