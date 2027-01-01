<?php

declare(strict_types=1);

namespace Domain\Artifacts\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use Domain\Artifacts\Models\ArtifactVisitor;
use Domain\Artifacts\Resources\ArtifactResource;
use Domain\Artifacts\Resources\ArtifactVisitorCommentResource;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Enums\ArchiveFilter;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Core\Inboxes\Models\Inbox;

/**
 * Writes the words of a visitor to the agent of an artifact, as the visitor, in the chat the person
 * who sends them has for its comments.
 */
final readonly class VisitorChatWriter
{
    public function __construct(
        private InboxesApi $inboxes,
        private CurrentActor $current,
    ) {}

    /**
     * Writes the comment once, however often it is asked.
     *
     * @param  Actor  $person
     * @param  Actor  $agent
     * @param  ArtifactResource  $artifact
     * @param  ArtifactVisitorCommentResource  $comment
     * @return void
     */
    public function write(
        Actor $person,
        Actor $agent,
        ArtifactResource $artifact,
        ArtifactVisitorCommentResource $comment,
    ): void {
        $inboxId = $this->chatOf($person, $agent, $artifact);
        $visitor = $this->visitorIn($inboxId, $artifact, $comment->name);
        $chat = RecordReference::to(Inbox::class, $inboxId)->toText();
        $key = new Some("visitor-comment:{$comment->id}");

        $this->current->actingAs($visitor->actorId(), fn () => $this->inboxes->send($chat, $comment->body, key: $key));
    }

    /**
     * The person's own chat with the agent for the comments on the artifact, opened when there is none.
     */
    private function chatOf(Actor $person, Actor $agent, ArtifactResource $artifact): string
    {
        $inboxIds = ArtifactVisitor::query()->forArtifact($artifact->id)->textsOf('inbox_id');

        $filters = InboxFilters::ownedBy([$person->actorId()])
            ->withAnyOf([$agent->actorId()])
            ->matching(ArchiveFilter::Active)
            ->only($inboxIds);

        foreach ($this->inboxes->findFirst($filters) as $chat) {
            return $chat->id;
        }

        $label = __('artifacts.visitor_comment.chat', ['title' => $artifact->title]);

        return $this->inboxes->createFor($person, $label, $agent)->id;
    }

    /**
     * The visitor of the chat with the name, who joins it when new there.
     */
    private function visitorIn(string $inboxId, ArtifactResource $artifact, string $name): ArtifactVisitor
    {
        foreach (ArtifactVisitor::query()->writingIn($inboxId, $name)->option() as $visitor) {
            return $visitor;
        }

        $visitor = ArtifactVisitor::create($artifact, $inboxId, $name);

        $this->inboxes->addMember($inboxId, $visitor->actorId());

        return $visitor;
    }
}
