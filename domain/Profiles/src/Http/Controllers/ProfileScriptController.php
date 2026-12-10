<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Controllers;

use App\Deprecated\Http\Controllers\JournalController;
use Domain\Profiles\Http\Pages\Profiles\Script\ProfileScriptPage;
use Inertia\Response;

/**
 * The script page of one profile, rendered from its page object.
 *
 * @deprecated
 */
final readonly class ProfileScriptController extends JournalController
{
    public function __invoke(): Response
    {
        return $this->renderPage(ProfileScriptPage::class);
    }
}
