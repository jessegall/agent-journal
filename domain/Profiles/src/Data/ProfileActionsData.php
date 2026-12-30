<?php

declare(strict_types=1);

namespace Domain\Profiles\Data;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Data\DialogReferenceData;
use App\Http\Data\PageActionData;
use App\Http\Data\RecordActionsData;
use App\Http\Data\ShippedCommands;
use Domain\Profiles\Commands\BringBackProfile\BringBackProfileCommand;
use Domain\Profiles\Commands\DeleteProfile\DeleteProfileCommand;
use Domain\Profiles\Commands\DuplicateProfile\DuplicateProfileCommand;
use Domain\Profiles\Commands\KeepProfileValues\KeepProfileValuesCommand;
use Domain\Profiles\Commands\ResetProfile\ResetProfileCommand;
use Domain\Profiles\Commands\TakeBackProfileReset\TakeBackProfileResetCommand;
use Domain\Profiles\Http\Dialogs\ProfilePreviewDialog;
use Domain\Profiles\Models\Profile;

/**
 * A profile's actions in its list item's menu and on its reader, built from the model.
 */
final class ProfileActionsData extends RecordActionsData
{
    /**
     * Reading what its agents read, duplicating it, showing its agents, what a user does with a
     * shipped one and deleting it; a deleted one is only put back.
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

        if ($profile->isRemoved()) {
            $bringBack = PageActionData::ofCommand(
                __('core.shipped.bring_back'),
                BringBackProfileCommand::class,
                $profile->id,
            );

            return self::of([])->withAction($bringBack);
        }

        $actions = self::of([$preview, $duplicate, $agents]);

        if ($profile->isShipped()) {
            $actions = $actions->withShippedActions(
                $profile,
                $profile->id,
                self::shippedCommands(),
                self::partLabels(),
            );
        }

        if ($profile->isShipped() && $profile->isEssential()) {
            return $actions;
        }

        return $actions->withDeleteAction(self::deleteOf($profile));
    }

    /**
     * The word for each part of a shipped profile.
     *
     * @return array<string, string>
     */
    public static function partLabels(): array
    {
        $labels = [];

        foreach (Profile::PARTS as $part) {
            $labels[$part] = __("profiles.parts.{$part}");
        }

        return $labels;
    }

    /**
     * The commands of the shipped parts of a profile.
     */
    public static function shippedCommands(): ShippedCommands
    {
        return new ShippedCommands(
            ResetProfileCommand::class,
            KeepProfileValuesCommand::class,
            TakeBackProfileResetCommand::class,
        );
    }

    /**
     * The reset of one part of a shipped profile to what the journal ships, which asks first; none while it stands as
     * shipped.
     *
     * @param  Profile  $profile
     * @param  string  $part
     * @return Option<PageActionData>
     */
    public static function resetOf(Profile $profile, string $part): Option
    {
        if (! in_array($part, $profile->changedParts(), true)) {
            return new None();
        }

        $label = __('core.shipped.reset');
        $reset = PageActionData::ofCommand($label, ResetProfileCommand::class, $profile->id, ['parts' => [$part]]);

        return new Some($reset->withConfirm(__('core.shipped.reset_question')));
    }

    /**
     * The delete of the profile, which asks first, in its menu.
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
