<?php

declare(strict_types=1);

namespace Domain\TestExtension\Http\Menus;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Http\Menus\Attributes\ExtendsMenu;
use App\Http\Menus\RecordMenu;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\ProfilesDomain;
use Domain\TestExtension\Commands\LimitNotesProfile\LimitNotesProfileCommand;

/**
 * Adds a step to the menu of a profile that lets its agents change no file.
 */
#[ExtendsMenu(RecordMenu::KEY)]
#[RequiresOptionalDomain(ProfilesDomain::class)]
final readonly class NotesLimitProfileMenuExtension extends NotesMenuExtension
{
    public function __construct()
    {
        parent::__construct(Profile::class, LimitNotesProfileCommand::class, 'profile', __('test_extension.limit_profile'));
    }
}
