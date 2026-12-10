<?php

declare(strict_types=1);

namespace Domain\Sequences\Http\Controllers;

use App\Deprecated\Http\Controllers\JournalController;
use Domain\Sequences\Http\Pages\Sequences\Runs\SequenceRunsPage;
use Inertia\Response;

/**
 * The sequence runs page, rendered from its page object: the runs list or one run.
 *
 * @deprecated
 */
final readonly class SequenceRunsController extends JournalController
{
    public function __invoke(): Response
    {
        return $this->renderPage(SequenceRunsPage::class);
    }
}
