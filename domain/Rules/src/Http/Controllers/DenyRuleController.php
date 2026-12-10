<?php

declare(strict_types=1);

namespace Domain\Rules\Http\Controllers;

use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\CommandBus;
use App\Http\Responses\PageActionResponder;
use Domain\Rules\Commands\DenyRule\DenyRuleCommand;
use Domain\Rules\Http\Requests\ReviewRuleRequest;
use Illuminate\Http\RedirectResponse;

/**
 * Denies a proposed rule by running the DenyRuleCommand command, then returns to the page the review came from (303). A
 * missing rule is not
 * found and a rule no longer proposed comes back as a review error, by the renderers in RulesServiceProvider.
 *
 * @deprecated
 */
final readonly class DenyRuleController
{
    #[DispatchesCommand(DenyRuleCommand::class)]
    public function __invoke(ReviewRuleRequest $request, CommandBus $commands, PageActionResponder $responses): RedirectResponse
    {
        $commands->run(new DenyRuleCommand($request->ruleId()));

        return $responses->back();
    }
}
