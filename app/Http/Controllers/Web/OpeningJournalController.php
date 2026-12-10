<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Controllers\JournalController;
use App\Http\Pages\Login\OpeningJournalPage;
use Inertia\Response;

/**
 * The page shown the moment after signing in, which opens the journal.
 *
 * @deprecated
 */
final readonly class OpeningJournalController extends JournalController
{
    public function __invoke(): Response
    {
        return $this->renderPage(OpeningJournalPage::class);
    }
}
