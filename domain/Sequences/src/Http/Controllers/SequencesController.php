<?php

declare(strict_types=1);

namespace Domain\Sequences\Http\Controllers;

use Domain\Sequences\Http\Pages\SequenceRuns\SequenceRunsPage;
use Domain\Sequences\Http\Pages\Sequences\SequencesPage;

/**
 * The Sequences pages, rendered from their page objects: the list with nothing chosen, a sequence, the editor of a new
 * sequence or of a sequence's steps, and the runs list or one run.
 */
final readonly class SequencesController
{
    public const string PAGE = SequencesPage::COMPONENT;

    public const string RUNS_PAGE = SequenceRunsPage::COMPONENT;

    public function index(): SequencesPage
    {
        return SequencesPage::from();
    }

    public function show(): SequencesPage
    {
        return SequencesPage::from();
    }

    public function create(): SequencesPage
    {
        return SequencesPage::from();
    }

    public function edit(): SequencesPage
    {
        return SequencesPage::from();
    }

    public function runs(): SequenceRunsPage
    {
        return SequenceRunsPage::from();
    }

    public function run(): SequenceRunsPage
    {
        return SequenceRunsPage::from();
    }
}
