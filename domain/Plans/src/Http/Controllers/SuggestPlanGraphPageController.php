<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Controllers;

use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\CommandBus;
use App\Http\Responses\PageActionResponder;
use Domain\Plans\Commands\SuggestPlanGraph\SuggestPlanGraphCommand;
use Domain\Plans\Http\Requests\PlanGraphRequest;
use Illuminate\Http\RedirectResponse;

/**
 * @deprecated
 */
final readonly class SuggestPlanGraphPageController
{
    #[DispatchesCommand(SuggestPlanGraphCommand::class)]
    public function __invoke(
        PlanGraphRequest $request,
        CommandBus $commands,
        PageActionResponder $responses,
    ): RedirectResponse {
        $commands->run(new SuggestPlanGraphCommand($request->plan()->id));

        return $responses->back();
    }
}
