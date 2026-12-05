<?php

declare(strict_types=1);

namespace Domain\Rules\Http\Controllers;

use Domain\Rules\Http\Layouts\Rules\RulesPageLayout;
use Domain\Rules\Http\Pages\Rules\RuleShowPage;
use Domain\Rules\Http\Pages\Rules\RulesIndexPage;

/**
 * The Rules pages: the list on its own address, and one rule read beside it at its own.
 */
final readonly class RulesController
{
    public const string PAGE = RulesPageLayout::COMPONENT;

    public function index(): RulesIndexPage
    {
        return RulesIndexPage::from();
    }

    public function rule(): RuleShowPage
    {
        return RuleShowPage::from();
    }
}
