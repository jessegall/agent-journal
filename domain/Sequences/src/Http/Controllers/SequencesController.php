<?php

declare(strict_types=1);

namespace Domain\Sequences\Http\Controllers;

use App\Deprecated\Http\Controllers\JournalController;
use Domain\Sequences\Http\Pages\Sequences\SequencesPage;
use Inertia\Response;

/**
 * The Sequences page, rendered from its page object: the list with nothing chosen, a sequence, or the editor of a new
 * sequence or of a sequence's steps.
 *
 * @deprecated
 */
final readonly class SequencesController extends JournalController
{
    public function __invoke(): Response
    {
        return $this->renderPage(SequencesPage::class);
    }
}
