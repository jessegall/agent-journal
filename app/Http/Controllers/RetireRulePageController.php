<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Bus\Attributes\DispatchesCommand;
use App\Http\Requests\Processes\ReviewRequest;
use App\Http\Responses\Processes\ReviewResponder;
use App\Shell\Commands\RetireShellRule\RetireShellRuleCommand;
use Illuminate\Http\RedirectResponse;

/**
 * The owner retires the rule the request shown uses, at the revision they read, with their reason.
 *
 * @deprecated
 */
final readonly class RetireRulePageController
{
    #[DispatchesCommand(RetireShellRuleCommand::class)]
    public function __invoke(ReviewRequest $form, string $rule, ReviewResponder $review): RedirectResponse
    {
        $ownerReview = $form->toData();

        return $review->run(new RetireShellRuleCommand(
            $rule,
            $ownerReview->expectedRevision,
            $ownerReview->reason,
        ));
    }
}
