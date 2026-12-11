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
        $fields = [
            new CreationFieldData('name', 'Name', CreationFieldType::Text, 'Reviewer', $profile->name),
            new CreationFieldData('program', 'Program', CreationFieldType::Text, 'claude', $profile->program),
            new CreationFieldData('model', 'Model', CreationFieldType::Text, 'sonnet', $profile->model),
            new CreationFieldData('brief', 'Brief', CreationFieldType::Multiline, 'How an agent of this profile works', $profile->brief),
        ];

        return CreationFormData::of('profiles.edit', $title, $fields, 'Save', $url);
    }
}
