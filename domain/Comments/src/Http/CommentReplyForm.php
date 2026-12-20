<?php

declare(strict_types=1);

namespace Domain\Comments\Http;

use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\CreationFieldData;
use App\Http\Data\CreationFormData;
use App\Http\Data\DialogReferenceData;
use Domain\Comments\Commands\CreateComment\CreateCommentCommand;
use Domain\Comments\Resources\CommentResource;

/**
 * The Reply form of a comment's reader: a comment on the same record that answers this one.
 */
final readonly class CommentReplyForm
{
    /**
     * The reply form of the comment.
     */
    public static function of(CommentResource $comment): CreationFormData
    {
        $values = [
            'record' => $comment->record,
            'parentCommentId' => $comment->id,
        ];

        return CreationFormData::of(
            DialogReferenceData::to(self::class),
            __('comments.reply_form.label'),
            [
                CreationFieldData::multiline(
                    'text',
                    __('comments.reply_form.label'),
                    __('comments.reply_form.placeholder'),
                ),
            ],
            __('comments.reply_form.label'),
            ReaderActionAddress::withoutRecord(CreateCommentCommand::class, $values),
        );
    }
}
