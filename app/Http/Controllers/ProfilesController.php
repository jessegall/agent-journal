<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Pages\Profiles\ProfileShowPage;
use App\Http\Pages\Profiles\ProfilesIndexPage;
use App\Http\Pages\Profiles\ProfilesPage;

/**
 * The Profiles pages: the list on its own address, and one profile read beside it at its own.
 */
final readonly class ProfilesController
{
    public const string PAGE = ProfilesPage::COMPONENT;

    public function index(): ProfilesIndexPage
    {
        return ProfilesIndexPage::from();
    }

    public function profile(): ProfileShowPage
    {
        return ProfileShowPage::from();
    }
}
