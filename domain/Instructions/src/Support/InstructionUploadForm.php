<?php

declare(strict_types=1);

namespace Domain\Instructions\Support;

use App\Engine\Options\Some;
use App\Http\Data\CreationFieldData;
use App\Http\Data\CreationFormData;
use App\Http\Data\DialogReferenceData;
use Domain\Instructions\Http\Controllers\UploadUserInstructionsController;

/**
 * The form that uploads Markdown files, each to become an instruction.
 */
final class InstructionUploadForm
{
    /**
     * The dialog that uploads Markdown files.
     */
    public static function dialog(): DialogReferenceData
    {
        return DialogReferenceData::to(UploadUserInstructionsController::class);
    }

    /**
     * The form that uploads Markdown files, each to become a piece.
     */
    public static function at(string $address): CreationFormData
    {
        $field = CreationFieldData::files(
            'files',
            __('instructions.upload.label'),
            '.md',
            new Some(__('instructions.upload.hint')),
        );

        return CreationFormData::of(
            self::dialog(),
            __('instructions.upload.title'),
            [$field],
            __('instructions.upload.submit'),
            $address,
        );
    }
}
