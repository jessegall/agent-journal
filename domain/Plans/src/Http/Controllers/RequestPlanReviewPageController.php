<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Controllers;

use App\Actors\Contracts\CurrentActor;
use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\CommandBus;
use App\Http\Responses\PageActionResponder;
use Domain\Plans\Commands\RequestPlanReview\RequestPlanReviewCommand;
use Domain\Plans\Http\Requests\PlanReviewRequest;
use Illuminate\Http\RedirectResponse;

/**
 * @deprecated
 */
final readonly class RequestPlanReviewPageController
{
    /**
     * The one asking on the page reviews the plan there.
     */
    #[DispatchesCommand(RequestPlanReviewCommand::class)]
    public function __invoke(
        PlanReviewRequest $request,
        CommandBus $commands,
        CurrentActor $actors,
        PageActionResponder $responses,
    ): RedirectResponse {
        $commands->run(new RequestPlanReviewCommand($request->planId(), [$actors->actor()]));

        return $responses->back();
    }
}
