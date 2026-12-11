<?php

declare(strict_types=1);

namespace Domain\Comments\Http\Controllers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Http\Responses\PageActionResponder;
use Domain\Comments\CommentsStore;
use Domain\Comments\Http\Requests\CreateCommentRequest;
use Illuminate\Http\RedirectResponse;

/**
 * The Comment action every record's reader offers.
 */
final readonly class CreateCommentController
{
    public function __construct(
        private CommentsStore $comments,
        private CurrentActor $current,
        private PageActionResponder $responder,
    ) {}

    /**
     * Writes the comment on the record and goes back to its page, saying it is added.
     */
    public function __invoke(CreateCommentRequest $request): RedirectResponse
    {
        $created = $this->comments->create($this->current->actor(), $request->comment());

        return $this->responder->backWithNotice($created->addedNotice());
    }
}
