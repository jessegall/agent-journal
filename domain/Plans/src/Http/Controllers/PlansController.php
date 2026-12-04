<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Controllers;

use Domain\Plans\Http\Pages\Plans\PlansPage;

/**
 * The Plans page, rendered from its page object.
 */
final readonly class PlansController
{
    public const string PAGE = PlansPage::COMPONENT;

    public function index(): PlansPage
    {
        return PlansPage::from();
    }

    public function plan(): PlansPage
    {
        return PlansPage::from();
    }

    public function phase(): PlansPage
    {
        return PlansPage::from();
    }

    public function planTask(): PlansPage
    {
        return PlansPage::from();
    }
}
