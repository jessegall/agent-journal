<?php

declare(strict_types=1);

namespace Domain\Comments\Data;

use App\Engine\Records\RecordReference;
use App\Http\Data\RecordActionsData;
use App\Http\Support\RecordAddressReader;
use Domain\Comments\Commands\DeleteComment\DeleteCommentCommand;
use Domain\Comments\Http\CommentReplyForm;
use Domain\Comments\Models\Comment;
use Illuminate\Container\Container;
use Illuminate\Support\Str;

/**
 * A comment's actions in its list item's menu and on its reader, built from the model.
 */
final class CommentActionsData extends RecordActionsData
{
    /**
     * The characters of the comment the question to delete it shows.
     */
    private const int NAMED_CHARACTERS = 37;

    /**
     * Answering the comment, opening the record it is on, then deleting it.
     */
    public static function fromComment(Comment $comment): self
    {
        $reply = CommentReplyForm::of($comment->asResource());
        $record = RecordReference::fromText($comment->record);
        $open = Container::getInstance()->make(RecordAddressReader::class)->openActionOf($record);
        $actions = self::of([])->withPrimaryForm(__('comments.reply_form.label'), $reply);

        foreach ($open as $action) {
            $actions = $actions->withAction($action);
        }

        return $actions->withDelete(
            DeleteCommentCommand::class,
            $comment->id,
            __('comments.actions.delete_question', ['name' => self::nameOf($comment)]),
            __('comments.actions.deleted'),
        );
    }

    /**
     * The first words of the comment, at most 40 characters.
     */
    private static function nameOf(Comment $comment): string
    {
        return Str::limit(Str::squish($comment->text), self::NAMED_CHARACTERS);
    }
}
