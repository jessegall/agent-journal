<?php

declare(strict_types=1);

namespace Domain\Profiles\Data;

use App\Http\Data\RecordReaderData;
use Domain\Profiles\Http\ProfileEditForm;
use Domain\Profiles\Models\Profile;

/**
 * A profile as the reader beside its list shows it, built from the model.
 */
final class ProfileReaderData extends RecordReaderData
{
    private const string READER_PROGRAM = 'Program';

    private const string READER_MODEL = 'Model';

    /**
     * The profile with its program, its model and its brief.
     */
    public static function fromProfile(Profile $profile): RecordReaderData
    {
        $form = ProfileEditForm::of($profile->asResource());

        return self::titled($profile->name)
            ->withMeta("Profile {$profile->number}")
            ->withField(self::READER_PROGRAM, $profile->program)
            ->withField(self::READER_MODEL, $profile->model)
            ->withMarkdownBody($profile->brief)
            ->withPrimaryFormAction(ProfileEditForm::LABEL, $form);
    }
}
