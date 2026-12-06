<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Bus\Attributes\DispatchesCommand;
use App\Http\Requests\Processes\ReviewRequest;
use App\Http\Responses\Processes\ReviewResponses;
use App\Shell\Commands\RestoreShellRule\RestoreShellRuleCommand;
use Illuminate\Http\RedirectResponse;

/**
 * The owner restores an earlier approved revision of the rule the request shown uses, as a new proposal.
 */
final readonly class RestoreRulePageController
{
    #[DispatchesCommand(RestoreShellRuleCommand::class)]
    public function __invoke(ReviewRequest $form, string $rule, ReviewResponses $review): RedirectResponse
    {
        $restore = $form->toData();

        return $review->run(new RestoreShellRuleCommand(
            $rule,
            $restore->fromRevision,
            $restore->expectedRevision,
            $restore->requestId,
        ));
    }
}
