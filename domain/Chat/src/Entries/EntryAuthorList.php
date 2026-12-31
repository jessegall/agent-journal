<?php

declare(strict_types=1);

namespace Domain\Chat\Entries;

use App\Engine\Domains\ChronologicalPosition;
use App\Engine\Options\Option;
use Domain\Chat\Data\ChatAuthorData;
use Domain\Chat\Data\ChatReplyData;
use Domain\Chat\Dto\EntryHead;
use Domain\Chat\Models\ChatMark;
use Domain\Core\Inboxes\Contracts\MessageContract;

/**
 * Who wrote the entries of a page, and who looks at them.
 */
final readonly class EntryAuthorList
{
    /**
     * @param  array<string, ChatAuthorData>  $authorsByActorId
     * @param  string  $viewerId
     */
    public function __construct(private array $authorsByActorId, private string $viewerId) {}

    /**
     * The author an actor shows as; the journal for an actor that is neither an agent nor a user.
     */
    public function authorOf(string $actorId): ChatAuthorData
    {
        return Option::fromArraysValue($this->authorsByActorId, $actorId)->getOrCall(ChatAuthorData::journal(...));
    }

    /**
     * Whether the actor is the viewer.
     */
    public function isViewer(string $actorId): bool
    {
        return $actorId === $this->viewerId;
    }

    /**
     * The reply line of an answered message.
     */
    public function replyOf(MessageContract $replied): ChatReplyData
    {
        $name = $this->authorOf($replied->actorId)->name;
        $isByViewer = $this->isViewer($replied->actorId);

        return ChatReplyData::ofMessage($replied->id, $name, $replied->body, $isByViewer);
    }

    /**
     * What every entry made of a mark has: its id, position, time and writer.
     *
     * @param  ChatMark  $mark
     * @return EntryHead
     */
    public function headOf(ChatMark $mark): EntryHead
    {
        return new EntryHead(
            $mark->id,
            ChronologicalPosition::of($mark)->toText(),
            $mark->created_at->toIso8601String(),
            $mark->actor_id,
            $this->authorOf($mark->actor_id),
        );
    }
}
