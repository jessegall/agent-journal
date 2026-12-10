<?php

declare(strict_types=1);

namespace Domain\Documents\Support;

use App\Bus\Contracts\RequestKey;
use App\Support\Data\RecordIdentity;
use Domain\Comments\Commands\PostComment\PostCommentCommand;
use Domain\Comments\Dtos\Support\CommentPosition;

/**
 * The comment a document or report command posts on its record, as the child command its handler yields.
 *
 * @deprecated
 */
final readonly class RecordCommentPoster
{
    public function __construct(private RequestKey $key) {}

    /**
     * @param  class-string  $command
     */
    public function commentOn(RecordIdentity $record, string $body, string $command): PostCommentCommand
    {
        return new PostCommentCommand($record, CommentPosition::wholeRecord(), $body, $this->key->requireFor($command));
    }
}
