<?php

declare(strict_types=1);

namespace Domain\Profiles\Data;

use App\Http\Data\DialogReferenceData;
use App\Http\Data\PageActionData;
use App\Http\Data\RecordActionsData;
use Domain\Profiles\Commands\DuplicateProfile\DuplicateProfileCommand;
use Domain\Profiles\Http\Dialogs\ProfilePreviewDialog;
use Domain\Profiles\Models\Profile;

/**
 * A profile's actions in its list item's menu and on its reader, built from the model.
 */
final class ProfileActionsData extends RecordActionsData
{
    /**
     * Reading what its agents read, duplicating it and showing its agents; the profile's own page changes and deletes
     * it in place, and picks its image.
     */
    public static function fromProfile(Profile $profile): self
    {
        $preview = PageActionData::dialog(
            __('core.instructions.preview.open'),
            DialogReferenceData::forRecord(ProfilePreviewDialog::class, $profile->id),
        );

        $label = __('profiles.actions.duplicate');
        $values = ['notice' => __('profiles.actions.duplicated')];
        $duplicate = PageActionData::ofCommand($label, DuplicateProfileCommand::class, $profile->id, $values);
        $agents = PageActionData::visit(__('profiles.actions.show_agents'), route('profiles.agents', $profile->id));

        return self::of([$preview, $duplicate, $agents]);
    }
}
