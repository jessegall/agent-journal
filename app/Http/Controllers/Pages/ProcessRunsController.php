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
    public const string RUNS_PAGE = 'processes/Runs';

    public const string RUN_PAGE = 'processes/Run';

    public const string OUTCOME_PAGE = 'processes/RunOutcome';

    public function __construct(private ResponseFactory $inertia) {}

    public function runs(): Response
    {
        return $this->inertia->render(self::RUNS_PAGE, RunListPage::from());
    }

    public function run(string $run): Response
    {
        return $this->inertia->render(self::RUN_PAGE, RunPage::from(['runId' => $run]));
    }

    public function outcome(string $run): Response
    {
        return $this->inertia->render(self::OUTCOME_PAGE, RunOutcomePage::from(['runId' => $run]));
    }
}
