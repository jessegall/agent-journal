<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Pages\Profiles\Script\ProfileScriptPage;
use Inertia\Response;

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
