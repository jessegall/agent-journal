<?php

declare(strict_types=1);

namespace Domain\Profiles\Data;

use App\Http\Data\PageActionData;
use App\Http\Data\RecordActionsData;
use Domain\Profiles\Commands\DeleteProfile\DeleteProfileCommand;
use Domain\Profiles\Models\Profile;

/**
 * A profile's actions, in its list item's menu, built from the model.
 */
final class ProfileActionsData extends RecordActionsData
{
    private const string DELETE_LABEL = 'Delete';

    private const string DELETE_QUESTION = 'Delete this profile?';

    private const string DELETED = 'Profile deleted.';

    /**
     * Deleting the profile, once it is confirmed.
     */
    public static function fromProfile(Profile $profile): self
    {
        $delete = PageActionData::deleteThrough(
            self::DELETE_LABEL,
            DeleteProfileCommand::class,
            $profile->id,
            self::DELETE_QUESTION,
            self::DELETED,
        );

        return self::of([$delete]);
    }
}
