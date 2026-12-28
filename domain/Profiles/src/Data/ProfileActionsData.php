<?php

declare(strict_types=1);

namespace Domain\Profiles\Data;

use App\Http\Data\DialogReferenceData;
use App\Http\Data\PageActionData;
use App\Http\Data\RecordActionsData;
use Domain\Profiles\Commands\DeleteProfile\DeleteProfileCommand;
use Domain\Profiles\Commands\DuplicateProfile\DuplicateProfileCommand;
use Domain\Profiles\Http\Dialogs\ProfilePreviewDialog;
use Domain\Profiles\Models\Profile;

/**
 * A profile's actions in its list item's menu and on its reader, built from the model.
 */
final class ProfileActionsData extends RecordActionsData
{
    /**
     * Reading what its agents read, duplicating it, showing its agents and deleting one that does not come with the
     * journal; the profile's own page changes it in place, and picks its image.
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

        $actions = self::of([$preview, $duplicate, $agents]);

        if ($profile->isShipped()) {
            return $actions;
        }

        return $actions->withDeleteAction(self::deleteOf($profile));
    }

    /**
     * The delete of the profile, which asks first, in its menu and at the end of its own page.
     */
    public static function deleteOf(Profile $profile): PageActionData
    {
        return PageActionData::deleteThrough(
            DeleteProfileCommand::class,
            $profile->id,
            __('profiles.actions.delete_question', ['name' => $profile->name]),
            __('profiles.actions.deleted'),
        );
    }
}
