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

    public function __invoke(): PlansPage
    {
        return PlansPage::from();
    }
}
