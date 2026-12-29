<?php

declare(strict_types=1);

namespace Domain\TestExtension\Http\Menus;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Http\Menus\Attributes\ExtendsMenu;
use App\Http\Menus\RecordMenu;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\ProfilesDomain;
use Domain\TestExtension\Commands\AddNotesProfile\AddNotesProfileCommand;

/**
 * Adds a step to the menu of a profile: a new profile for the notes, whose agents may use the same.
 */
#[ExtendsMenu(RecordMenu::KEY)]
#[RequiresOptionalDomain(ProfilesDomain::class)]
final readonly class NotesProfileMenuExtension extends NotesMenuExtension
{
    public function __construct()
    {
        parent::__construct(Profile::class, AddNotesProfileCommand::class, 'profile', __('test_extension.add_profile'));
    }
}
