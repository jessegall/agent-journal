<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Pages\Profiles\ProfilesPage;

/**
 * The Profiles page, on its own address and with a profile read beside the list, rendered from its page object.
 */
final readonly class ProfilesController
{
    public const string PAGE = ProfilesPage::COMPONENT;

    public function __invoke(): ProfilesPage
    {
        return ProfilesPage::from();
    }
}
