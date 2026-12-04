<?php

declare(strict_types=1);

namespace App\Http\Controllers\Pages;

use App\Http\Pages\Run\RunPage;
use App\Http\Pages\RunList\RunListPage;
use App\Http\Pages\RunOutcome\RunOutcomePage;

/**
 * The process runs pages, rendered from their page objects: the runs, one run, and a run's outcome.
 */
final readonly class ProcessRunsController
{
    public const string RUNS_PAGE = RunListPage::COMPONENT;

    public const string RUN_PAGE = RunPage::COMPONENT;

    public const string OUTCOME_PAGE = RunOutcomePage::COMPONENT;

    public function runs(): RunListPage
    {
        return RunListPage::from();
    }

    public function run(): RunPage
    {
        return RunPage::from();
    }

    public function outcome(): RunOutcomePage
    {
        return RunOutcomePage::from();
    }
}
