<?php

declare(strict_types=1);

namespace Domain\Comments\Listeners;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Actors\UserActorType;
use App\Engine\Bus\Attributes\DisplayOnly;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\RecordReference;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\ChatApi;
use Domain\Comments\Events\CommentTold;
use Domain\Comments\Models\Comment;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Enums\ArchiveFilter;
use Domain\Core\Inboxes\InboxFilters;

/**
 * Shows a comment of a user in the newest active chat they share with the agent that was notified of it.
 */
#[DisplayOnly]
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class ShowToldComment
{
    public function __construct(
        private ActorResolver $actors,
        private CurrentActor $current,
        private UserActorType $users,
        private InboxesApi $inboxes,
        private ChatApi $chats,
    ) {}

    /**
     * Writes the place of the comment in that chat, as its writer; a comment of an agent shows in none.
     */
    public function handle(CommentTold $told): void
    {
        $writer = $this->actors->actorOf($told->writerActorId);

        if (! $this->users->includes($writer)) {
            return;
        }

        $agent = $this->actors->actorOf($told->actorId);
        $filters = InboxFilters::forActor($agent)->alsoWith($writer)->matching(ArchiveFilter::Active)->limit(1);
        $comment = RecordReference::to(Comment::class, $told->commentId);

        foreach ($this->inboxes->findMany($filters) as $inbox) {
            $this->current->actingAs($writer->actorId(), fn () => $this->chats->showRecord($inbox->id, $comment));
        }
    }
}
