<?php

declare(strict_types=1);

namespace Domain\Rules\Http\Controllers;

use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\CommandBus;
use App\Http\Responses\PageActionResponder;
use Domain\Rules\Commands\ApproveRule\ApproveRuleCommand;
use Domain\Rules\Http\Requests\ReviewRuleRequest;
use Domain\Rules\Http\Resolvers\RuleOwnerResolver;
use Illuminate\Http\RedirectResponse;

/**
 * Approves a proposed rule by running the ApproveRuleCommand command, then returns to the page the review came from (303). A
 * missing rule is not
 * found and a rule no longer proposed comes back as a review error, by the renderers in RulesServiceProvider.
 *
 * @deprecated
 */
final readonly class ApproveRuleController
{
    #[DispatchesCommand(ApproveRuleCommand::class)]
    public function __invoke(
        ReviewRuleRequest $request,
        RuleOwnerResolver $owner,
        CommandBus $commands,
        PageActionResponder $responses,
    ): RedirectResponse {
        $commands->run(new ApproveRuleCommand($request->ruleId(), $owner->resolve()));

        return $responses->back();
    }
}
