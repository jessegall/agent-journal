<?php

declare(strict_types=1);

namespace Domain\Comments\Http;

use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\CreationFieldData;
use App\Http\Data\CreationFormData;
use App\Http\Enums\CreationFieldType;
use Domain\Comments\Commands\CreateComment\CreateCommentCommand;
use Domain\Comments\Resources\CommentResource;

/**
 * The Reply form of a comment's reader: a comment on the same record that answers this one.
 */
final readonly class CommentReplyForm
{
    /**
     * The word on the reader's Reply button.
     */
    public const string LABEL = 'Reply';

    /**
     * The reply form of the comment.
     */
    public static function of(CommentResource $comment): CreationFormData
    {
        $values = [
            'record' => $comment->record,
            'answersCommentId' => $comment->id,
        ];

        $url = ReaderActionAddress::withoutRecord(CreateCommentCommand::class, $values);

        return CreationFormData::of('comments.reply', self::LABEL, [CreationFieldData::from([
            'name' => 'text',
            'label' => self::LABEL,
            'type' => CreationFieldType::Multiline,
            'placeholder' => 'Your answer',
        ])], self::LABEL, $url);
    }
}
