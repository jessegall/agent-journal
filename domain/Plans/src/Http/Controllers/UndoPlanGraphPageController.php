<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Controllers;

use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\CommandBus;
use App\Http\Responses\PageActionResponses;
use Domain\Plans\Commands\UndoPlanGraph\UndoPlanGraphCommand;
use Domain\Plans\Http\Requests\PlanGraphRequest;
use Illuminate\Http\RedirectResponse;

final readonly class UndoPlanGraphPageController
{
    #[DispatchesCommand(UndoPlanGraphCommand::class)]
    public function __invoke(
        PlanGraphRequest $request,
        CommandBus $commands,
        PageActionResponses $responses,
    ): RedirectResponse {
        $commands->run(new UndoPlanGraphCommand($request->plan()->id));

        return $responses->back();
    }
}
