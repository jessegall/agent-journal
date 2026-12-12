<?php

declare(strict_types=1);

namespace Domain\Profiles\Data;

use App\Http\Data\RecordActionsData;
use Domain\Profiles\Commands\DeleteProfile\DeleteProfileCommand;
use Domain\Profiles\Http\ProfileForm;
use Domain\Profiles\Models\Profile;

/**
 * A profile's actions in its list item's menu and on its reader, built from the model.
 */
final class ProfileActionsData extends RecordActionsData
{
    private const string DELETE_QUESTION = 'Delete this profile?';

    private const string DELETED = 'Profile deleted.';

    /**
     * Editing the profile, then deleting it.
     */
    public static function fromProfile(Profile $profile): self
    {
        $edit = ProfileForm::forEdit($profile);

        return self::of([])
            ->withPrimaryForm(ProfileForm::EDIT_LABEL, $edit)
            ->withDelete(DeleteProfileCommand::class, $profile->id, self::DELETE_QUESTION, self::DELETED);
    }
}
