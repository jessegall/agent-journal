<?php

declare(strict_types=1);

namespace Domain\Code\Tests\Support;

use Domain\Code\Commands\CommentOnCode\CommentOnCodeCommand;
use Domain\Code\Data\CodeCommentData;
use Domain\Code\Models\CodeComment;

/**
 * Writes comments on lines of a file for a test, as a person sends them.
 */
trait SeedsCodeComments
{
    /**
     * A comment of the acting person on a line of the file, sent to the chat.
     */
    protected function commentOn(string $projectId, string $inboxId, string $path, int $line, string $words): CodeComment
    {
        $lead = "{$path}, line {$line}, in your project folder";
        $block = "{$lead}\n\n```ts lines={$line} project={$projectId} file={$path}\nx\n```";
        $data = CodeCommentData::new($words, $block, $path, $line, 'x', false, 'x', '', '', $line);

        $this->dispatch(new CommentOnCodeCommand($projectId, $inboxId, $data));

        return CodeComment::query()->inProject($projectId)->atPath($path)->latest('id')->firstOrFail();
    }
}
