<?php

declare(strict_types=1);

namespace Domain\Profiles\Http;

use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\CreationFieldData;
use App\Http\Data\CreationFormData;
use App\Http\Enums\CreationFieldType;
use Domain\Profiles\Commands\UpdateProfile\UpdateProfileCommand;
use Domain\Profiles\Resources\ProfileResource;

/**
 * The Edit form of a profile's reader: its name, program, model and brief, filled with the profile as it is.
 */
final readonly class ProfileEditForm
{
    /**
     * The word on the reader's Edit button.
     */
    public const string LABEL = 'Edit';

    /**
     * The edit form of the profile.
     */
    public static function of(ProfileResource $profile): CreationFormData
    {
        $title = "Edit profile {$profile->number}";
        $url = ReaderActionAddress::of(UpdateProfileCommand::class, $profile->id);

        return CreationFormData::of('profiles.edit', $title, [
            CreationFieldData::from([
                'name' => 'name',
                'label' => 'Name',
                'type' => CreationFieldType::Text,
                'placeholder' => 'Reviewer',
                'value' => $profile->name,
            ]),
            CreationFieldData::from([
                'name' => 'program',
                'label' => 'Program',
                'type' => CreationFieldType::Text,
                'placeholder' => 'claude',
                'value' => $profile->program,
            ]),
            CreationFieldData::from([
                'name' => 'model',
                'label' => 'Model',
                'type' => CreationFieldType::Text,
                'placeholder' => 'sonnet',
                'value' => $profile->model,
            ]),
            CreationFieldData::from([
                'name' => 'brief',
                'label' => 'Brief',
                'type' => CreationFieldType::Multiline,
                'placeholder' => 'How an agent of this profile works',
                'value' => $profile->brief,
            ]),
        ], 'Save', $url);
    }
}
