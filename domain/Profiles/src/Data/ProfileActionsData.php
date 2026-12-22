<?php

declare(strict_types=1);

namespace Domain\Profiles\Data;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Http\Data\CreationFormData;
use App\Http\Data\DialogReferenceData;
use App\Http\Data\PageActionData;
use App\Http\Data\RecordActionsData;
use Domain\Profiles\Commands\DeleteProfile\DeleteProfileCommand;
use Domain\Profiles\Commands\DuplicateProfile\DuplicateProfileCommand;
use Domain\Profiles\Http\Dialogs\ProfilePreviewDialog;
use Domain\Profiles\Http\ProfileForm;
use Domain\Profiles\Models\Profile;
use Illuminate\Container\Container;

/**
 * A profile's actions in its list item's menu and on its reader, built from the model.
 */
final class ProfileActionsData extends RecordActionsData
{
    /**
     * Editing the profile, choosing its toolkits, reading what its agents read, duplicating it, showing its agents, then deleting it.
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

        $toolkits = PageActionData::visit(
            __('profiles.actions.choose_toolkits'),
            route('profiles.toolkits', $profile->id),
        );

        if ($profile->isShipped()) {
            return self::of([$preview, $duplicate, $agents]);
        }

        return self::of([$toolkits, $preview, $duplicate, $agents])
            ->withPrimaryForm(__('profiles.form.edit_label'), self::editForm($profile))
            ->withDelete(
                DeleteProfileCommand::class,
                $profile->id,
                __('profiles.actions.delete_question'),
                __('profiles.actions.deleted'),
            );
    }

    /**
     * The form that changes the profile, with the pieces the viewer gets.
     */
    private static function editForm(Profile $profile): CreationFormData
    {
        $form = Container::getInstance()->make(ProfileForm::class);
        $viewer = Container::getInstance()->make(CurrentActor::class)->actor();

        return $form->forEdit($profile, $viewer);
    }
}
