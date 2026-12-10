<?php

declare(strict_types=1);

namespace Domain\Comments\Http\Pages;

use Domain\Comments\Http\Layouts\CommentsPageLayout;
use Illuminate\Http\Request;

/**
 * One comment beside the list. Opening it changes nothing.
 */
final class CommentShowPage extends CommentsPageLayout
{
    protected function selectedKey(Request $request): string|null
    {
        return $this->commentId($request);
    }

    protected function props(Request $request): array
    {
        $comment = $this->comments->findOrFail($this->commentId($request));

        return ['target' => $comment->asResource()];
    }

    /**
     * The id of the comment the route names.
     */
    private function commentId(Request $request): string
    {
        return (string) $request->route('comment');
    }
}
