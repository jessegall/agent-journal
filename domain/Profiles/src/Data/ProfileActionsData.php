<?php

declare(strict_types=1);

namespace Domain\Profiles\Data;

use App\Http\Data\InstructionPreviewData;
use App\Http\Data\PageActionData;
use App\Http\Data\RecordActionsData;
use Domain\Profiles\Commands\DeleteProfile\DeleteProfileCommand;
use Domain\Profiles\Commands\DuplicateProfile\DuplicateProfileCommand;
use Domain\Profiles\Http\ProfileForm;
use Domain\Profiles\Models\Profile;

/**
 * A profile's actions in its list item's menu and on its reader, built from the model.
 */
final class ProfileActionsData extends RecordActionsData
{
    /**
     * Editing the profile, reading what its agents read, duplicating it, showing its agents, then deleting it.
     */
    public static function fromProfile(Profile $profile): self
    {
        $edit = ProfileForm::forEdit($profile);
        $preview = InstructionPreviewData::openAction()->onPage(route('profiles.show', $profile->id));
        $label = __('profiles.actions.duplicate');
        $values = ['notice' => __('profiles.actions.duplicated')];
        $duplicate = PageActionData::ofCommand($label, DuplicateProfileCommand::class, $profile->id, $values);
        $agents = PageActionData::visit(__('profiles.actions.show_agents'), route('profiles.agents', $profile->id));

        return self::of([$preview, $duplicate, $agents])
            ->withPrimaryForm(__('profiles.form.edit_label'), $edit)
            ->withDelete(
                DeleteProfileCommand::class,
                $profile->id,
                __('profiles.actions.delete_question'),
                __('profiles.actions.deleted'),
            );
    }
}
