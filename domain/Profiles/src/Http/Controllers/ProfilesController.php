<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Controllers;

use App\Deprecated\Http\Controllers\JournalController;
use Domain\Profiles\Http\Pages\Profiles\ProfileShowPage;
use Domain\Profiles\Http\Pages\Profiles\ProfilesIndexPage;
use Inertia\Response;

/**
 * The Profiles pages: the list on its own address, and one profile read beside it at its own.
 *
 * @deprecated
 */
final readonly class ProfilesController extends JournalController
{
    public function index(): Response
    {
        return $this->renderPage(ProfilesIndexPage::class);
    }

    public function profile(): Response
    {
        return $this->renderPage(ProfileShowPage::class);
    }
}
