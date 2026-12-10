<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Bus\Attributes\DispatchesCommand;
use App\Http\Requests\Processes\ApproveBundleRequest;
use App\Http\Responses\Processes\ReviewResponder;
use App\Projects\Contracts\CurrentProject;
use App\Shell\Commands\ApproveRuleBundle\ApproveRuleBundleCommand;
use Illuminate\Http\RedirectResponse;

/**
 * The owner activates a module's rule bundle at the digest shown on the review list.
 *
 * @deprecated
 */
final readonly class ApproveBundlePageController
{
    #[DispatchesCommand(ApproveRuleBundleCommand::class)]
    public function __invoke(ApproveBundleRequest $form, ReviewResponder $review, CurrentProject $projects): RedirectResponse
    {
        return $review->run(new ApproveRuleBundleCommand(
            $form->module(),
            $form->moduleVersion(),
            $form->digest(),
            $projects->selection()->key(),
        ));
    }
}
