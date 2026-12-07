<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Controllers;

use Domain\Profiles\Http\Pages\Profiles\Script\ProfileScriptPage;
use Inertia\Response;
use App\Http\Controllers\JournalController;

/**
 * The script page of one profile, rendered from its page object.
 */
final readonly class ProfileScriptController extends JournalController
{
    public function __invoke(): Response
    {
        return $this->renderPage(ProfileScriptPage::class);
    }
}
