<?php

declare(strict_types=1);

namespace Domain\Comments\Http;

use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\CreationFieldData;
use App\Http\Data\CreationFormData;
use Domain\Comments\Commands\CreateComment\CreateCommentCommand;

/**
 * Builds the form that writes a comment on a record.
 */
final class CommentForm
{
    /**
     * The dialog.
     */
    public const string DIALOG = 'comments.create';

    /**
     * The form that writes a comment on the record its reference text names, such as document:42.
     */
    public static function forRecord(string $record): CreationFormData
    {
        $url = ReaderActionAddress::withoutRecord(CreateCommentCommand::class, ['record' => $record]);
        $label = __('comments.comment_form.label');
        $fields = [CreationFieldData::multiline('text', $label, __('comments.comment_form.placeholder'))];

        return CreationFormData::of(self::DIALOG, $label, $fields, $label, $url);
    }
}
