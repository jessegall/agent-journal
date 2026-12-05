<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Controllers;

use Domain\Plans\Http\Pages\Plans\PlanGraphPage;
use Domain\Plans\Http\Pages\Plans\PlanPhasePage;
use Domain\Plans\Http\Pages\Plans\PlansIndexPage;
use Domain\Plans\Http\Pages\Plans\PlansPage;
use Domain\Plans\Http\Pages\Plans\PlanTaskPage;
use Domain\Plans\Http\Pages\Plans\PlanTasksPage;

/**
 * The Plans pages, each rendered from its page object.
 */
final readonly class PlansController
{
    public const string PAGE = PlansPage::COMPONENT;

    public function index(): PlansIndexPage
    {
        return PlansIndexPage::from();
    }

    public function plan(): PlanTasksPage
    {
        return PlanTasksPage::from();
    }

    public function graph(): PlanGraphPage
    {
        return PlanGraphPage::from();
    }

    public function phase(): PlanPhasePage
    {
        return PlanPhasePage::from();
    }

    public function task(): PlanTaskPage
    {
        return PlanTaskPage::from();
    }
}
