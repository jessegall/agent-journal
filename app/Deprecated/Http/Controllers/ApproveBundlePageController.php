<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Controllers;

use App\Deprecated\Bus\Attributes\DispatchesCommand;
use App\Deprecated\Http\Requests\Processes\ApproveBundleRequest;
use App\Deprecated\Http\Responses\Processes\ReviewResponder;
use App\Deprecated\Projects\Contracts\CurrentProject;
use App\Deprecated\Shell\Commands\ApproveRuleBundle\ApproveRuleBundleCommand;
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
