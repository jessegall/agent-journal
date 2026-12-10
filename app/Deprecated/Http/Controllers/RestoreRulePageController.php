<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Controllers;

use App\Deprecated\Bus\Attributes\DispatchesCommand;
use App\Deprecated\Http\Requests\Processes\ReviewRequest;
use App\Deprecated\Http\Responses\Processes\ReviewResponder;
use App\Deprecated\Shell\Commands\RestoreShellRule\RestoreShellRuleCommand;
use Illuminate\Http\RedirectResponse;

/**
 * The owner restores an earlier approved revision of the rule the request shown uses, as a new proposal.
 *
 * @deprecated
 */
final readonly class RestoreRulePageController
{
    #[DispatchesCommand(RestoreShellRuleCommand::class)]
    public function __invoke(ReviewRequest $form, string $rule, ReviewResponder $review): RedirectResponse
    {
        $restore = $form->toData();

        return $review->run(new RestoreShellRuleCommand(
            $rule,
            fromRevision: $restore->fromRevision,
            expectedRevision: $restore->expectedRevision,
            requestId: $restore->requestId,
        ));
    }
}
