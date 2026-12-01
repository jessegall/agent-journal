<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Controllers;

use Domain\Plans\Http\Requests\PhaseRequest;
use Domain\Plans\Http\Requests\PlanRequest;
use Domain\Plans\Http\Requests\PlanTaskRequest;
use Domain\Plans\Http\View\PlansPage;
use Inertia\Response;
use Inertia\ResponseFactory;

/**
 * The Plans page, rendered from its page object.
 */
final readonly class PlansController
{
    public const string PAGE = 'plans/Index';

    public function __construct(private ResponseFactory $inertia) {}

    public function index(): Response
    {
        return $this->inertia->render(self::PAGE, PlansPage::from());
    }

    public function plan(PlanRequest $request): Response
    {
        return $this->inertia->render(self::PAGE, PlansPage::from(['planId' => $request->planId()]));
    }

    public function phase(PhaseRequest $request): Response
    {
        return $this->inertia->render(self::PAGE, PlansPage::from(['phaseRequest' => $request]));
    }

    public function planTask(PlanTaskRequest $request): Response
    {
        return $this->inertia->render(self::PAGE, PlansPage::from(['planTaskRequest' => $request]));
    }
}
