<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Controllers;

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

    public function __invoke(): Response
    {
        return $this->inertia->render(self::PAGE, PlansPage::from());
    }
}
