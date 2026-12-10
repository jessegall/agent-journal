<?php

declare(strict_types=1);

namespace Domain\Rules\Http\Controllers;

use App\Http\Controllers\JournalController;
use Domain\Rules\Http\Pages\Rules\RuleShowPage;
use Domain\Rules\Http\Pages\Rules\RulesIndexPage;
use Inertia\Response;

/**
 * The Rules pages: the list on its own address, and one rule read beside it at its own.
 *
 * @deprecated
 */
final readonly class RulesController extends JournalController
{
    public function index(): Response
    {
        return $this->renderPage(RulesIndexPage::class);
    }

    public function rule(): Response
    {
        return $this->renderPage(RuleShowPage::class);
    }
}
