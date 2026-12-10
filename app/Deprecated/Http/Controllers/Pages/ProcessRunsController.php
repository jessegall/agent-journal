<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Controllers\Pages;

use App\Deprecated\Http\Controllers\JournalController;
use App\Deprecated\Http\Pages\Run\RunPage;
use App\Deprecated\Http\Pages\RunList\RunListPage;
use App\Deprecated\Http\Pages\RunOutcome\RunOutcomePage;
use Inertia\Response;

/**
 * The process runs pages, rendered from their page objects: the runs, one run, and a run's outcome.
 *
 * @deprecated
 */
final readonly class ProcessRunsController extends JournalController
{
    public function runs(): Response
    {
        return $this->renderPage(RunListPage::class);
    }

    public function run(): Response
    {
        return $this->renderPage(RunPage::class);
    }

    public function outcome(): Response
    {
        return $this->renderPage(RunOutcomePage::class);
    }
}
