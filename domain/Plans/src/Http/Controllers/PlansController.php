<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Controllers;

use Domain\Plans\Http\Pages\Plans\PlansPage;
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

    public function plan(): Response
    {
        return $this->inertia->render(self::PAGE, PlansPage::from());
    }

    public function phase(): Response
    {
        return $this->inertia->render(self::PAGE, PlansPage::from());
    }

    public function planTask(): Response
    {
        return $this->inertia->render(self::PAGE, PlansPage::from());
    }
}
