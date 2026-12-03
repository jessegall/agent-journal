<?php

declare(strict_types=1);

namespace App\Http\Controllers\Pages;

use App\Http\View\Processes\RunListPage;
use App\Http\View\Processes\RunOutcomePage;
use App\Http\View\Processes\RunPage;
use Inertia\Response;
use Inertia\ResponseFactory;

/**
 * The process runs pages, rendered from their page objects: the runs, one run, and a run's outcome.
 */
final readonly class ProcessRunsController
{
    public const string RUNS_PAGE = 'processes/Index';

    public const string RUN_PAGE = 'processes/Run';

    public const string OUTCOME_PAGE = 'processes/RunOutcome';

    public function __construct(private ResponseFactory $inertia) {}

    public function runs(): Response
    {
        $page = RunListPage::from();

        return $this->inertia->render(self::RUNS_PAGE, $page)->with('title', $page->title());
    }

    public function run(): Response
    {
        $page = RunPage::from();

        return $this->inertia->render(self::RUN_PAGE, $page)->with('title', $page->title());
    }

    public function outcome(): Response
    {
        $page = RunOutcomePage::from();

        return $this->inertia->render(self::OUTCOME_PAGE, $page)->with('title', $page->title());
    }
}
