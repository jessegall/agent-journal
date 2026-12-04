<?php

declare(strict_types=1);

namespace Domain\Rules\Http\Controllers;

use Domain\Rules\Http\Pages\Rules\RulesPage;

/**
 * The Rules page, rendered from its page object.
 */
final readonly class RulesController
{
    public const string PAGE = RulesPage::COMPONENT;

    public function __invoke(): RulesPage
    {
        return RulesPage::from();
    }
}
