<?php

declare(strict_types=1);

namespace Domain\TestExtension\Http\Menus;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Http\Menus\Attributes\ExtendsMenu;
use App\Http\Menus\RecordMenu;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\ProfilesDomain;
use Domain\TestExtension\Commands\RemoveNotesProfile\RemoveNotesProfileCommand;

/**
 * Adds a step to the menu of a profile that deletes it.
 */
#[ExtendsMenu(RecordMenu::KEY)]
#[RequiresOptionalDomain(ProfilesDomain::class)]
final readonly class NotesRemoveProfileMenuExtension extends NotesMenuExtension
{
    public function __construct()
    {
        parent::__construct(Profile::class, RemoveNotesProfileCommand::class, 'profile', __('test_extension.remove_profile'));
    }
}
