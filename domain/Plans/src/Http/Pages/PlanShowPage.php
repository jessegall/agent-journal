<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Pages;

use Domain\Plans\Http\Layouts\PlansPageLayout;
use Domain\Plans\Models\Phase;
use Illuminate\Http\Request;

/**
 * One plan beside the list, with its phases and the ids of their tasks. Opening it changes nothing.
 */
final class PlanShowPage extends PlansPageLayout
{
    protected function selectedKey(Request $request): string|null
    {
        return $this->planId($request);
    }

    protected function props(Request $request): array
    {
        $plan = $this->plans->findOrFail($this->planId($request));
        $phases = $this->plans->phasesOf($plan)->map(static fn (Phase $phase) => $phase->asResource());

        return [
            'target' => $plan->asResource(),
            'phases' => $phases->all(),
        ];
    }

    /**
     * The id of the plan in the address.
     */
    private function planId(Request $request): string
    {
        return (string) $request->route('plan');
    }
}
