<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Controllers;

use App\Http\Controllers\JournalController;
use Domain\Plans\Http\Pages\Plans\PlanGraphPage;
use Domain\Plans\Http\Pages\Plans\PlanPhasePage;
use Domain\Plans\Http\Pages\Plans\PlansIndexPage;
use Domain\Plans\Http\Pages\Plans\PlanTaskPage;
use Domain\Plans\Http\Pages\Plans\PlanTasksPage;
use Inertia\Response;

/**
 * The Plans pages, each rendered from its page object.
 *
 * @deprecated
 */
final readonly class PlansController extends JournalController
{
    public function index(): Response
    {
        return $this->renderPage(PlansIndexPage::class);
    }

    public function plan(): Response
    {
        return $this->renderPage(PlanTasksPage::class);
    }

    public function graph(): Response
    {
        return $this->renderPage(PlanGraphPage::class);
    }

    public function phase(): Response
    {
        return $this->renderPage(PlanPhasePage::class);
    }

    public function task(): Response
    {
        return $this->renderPage(PlanTaskPage::class);
    }
}
