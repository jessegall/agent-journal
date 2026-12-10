<?php

declare(strict_types=1);

namespace Domain\Rules\Http\Controllers;

use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\CommandBus;
use App\Http\Responses\PageActionResponder;
use Domain\Rules\Commands\RemoveRule\RemoveRuleCommand;
use Domain\Rules\Http\Requests\ReviewRuleRequest;
use Illuminate\Http\RedirectResponse;

/**
 * @deprecated
 */
final readonly class RemoveRuleController
{
    #[DispatchesCommand(RemoveRuleCommand::class)]
    public function __invoke(ReviewRuleRequest $request, CommandBus $commands, PageActionResponder $responses): RedirectResponse
    {
        $commands->run(new RemoveRuleCommand($request->ruleId()));

        return $responses->back();
    }
}
