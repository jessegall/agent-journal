<?php

declare(strict_types=1);

namespace Domain\Sequences\Http\Controllers;

use Domain\Sequences\Http\View\SequenceRunsPage;
use Domain\Sequences\Http\View\SequencesPage;
use Inertia\Response;
use Inertia\ResponseFactory;

/**
 * The Sequences pages, rendered from their page objects: the list with nothing chosen, a sequence, the editor of a new
 * sequence or of a sequence's steps, and the runs list or one run.
 */
final readonly class SequencesController
{
    public const string PAGE = 'sequences/Index';

    public const string RUNS_PAGE = 'sequences/Runs';

    public function __construct(private ResponseFactory $inertia) {}

    public function index(): Response
    {
        return $this->inertia->render(self::PAGE, SequencesPage::from());
    }

    public function show(string $sequence): Response
    {
        return $this->inertia->render(self::PAGE, SequencesPage::from(['sequenceId' => $sequence]));
    }

    public function create(): Response
    {
        return $this->inertia->render(self::PAGE, SequencesPage::from(['isEditing' => true]));
    }

    public function edit(string $sequence): Response
    {
        return $this->inertia->render(self::PAGE, SequencesPage::from([
            'sequenceId' => $sequence,
            'isEditing' => true,
        ]));
    }

    public function runs(): Response
    {
        return $this->inertia->render(self::RUNS_PAGE, SequenceRunsPage::from());
    }

    public function run(int $run): Response
    {
        return $this->inertia->render(self::RUNS_PAGE, SequenceRunsPage::from(['runNumber' => $run]));
    }
}
