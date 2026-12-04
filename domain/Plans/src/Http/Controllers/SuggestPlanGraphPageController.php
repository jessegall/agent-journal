<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Controllers;

use App\Http\Responses\PageActionResponses;
use Domain\Plans\Http\Requests\PlanGraphRequest;
use Domain\Plans\Support\Plan\PlanGraphEditor;
use Illuminate\Http\RedirectResponse;

final readonly class SuggestPlanGraphPageController
{
    public function __invoke(
        PlanGraphRequest $request,
        PlanGraphEditor $editing,
        PageActionResponses $responses,
    ): RedirectResponse {
        $editing->suggest($request->plan());

        return $responses->back();
    }
}
