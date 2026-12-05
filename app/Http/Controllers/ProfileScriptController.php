<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Pages\Profiles\Script\ProfileScriptPage;

/**
 * The script page of one profile, rendered from its page object.
 */
final readonly class ProfileScriptController
{
    public function __invoke(): ProfileScriptPage
    {
        return ProfileScriptPage::from();
    }
}
