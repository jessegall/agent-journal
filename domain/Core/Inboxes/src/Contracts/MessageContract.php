<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Contracts;

use App\Engine\Domains\Exceptions\RelationNotSelected;
use App\Engine\Options\Option;
use Illuminate\Support\Collection;

/**
 * A message with what it says, as other domains get it.
 */
interface MessageContract extends MessageHeader
{
    /**
     * What the message says, in Markdown.
     */
    public string $body { get; }

    /**
     * Whether its writer marked it as one the user has to see.
     */
    public bool $isImportant { get; }

    /**
     * Whether its writer wrote it on the way, to nobody.
     */
    public bool $isNarration { get; }

    /**
     * Whether a person typed it on a page of the journal.
     */
    public bool $isFromPage { get; }

    /**
     * What the page showed the writer of one typed there; empty for any other.
     *
     * @var list<string>
     */
    public array $seenIds { get; }

    /**
     * The messages the turn that wrote it took; none outside a turn.
     *
     * @var list<string>
     */
    public array $turnIds { get; }

    /**
     * The agent whose message started the turn these words open; none for any other message.
     *
     * @var Option<string>
     */
    public Option $writtenForActorId { get; }

    /**
     * The message this one replies to; none when it replies to none.
     *
     * @var Option<string>
     */
    public Option $repliesToMessageId { get; }

    /**
     * The same for each message of one that went to several agents; none for one alone.
     *
     * @var Option<string>
     */
    public Option $bulkId { get; }

    /**
     * Whether another actor than the viewer replied to it.
     *
     * @return bool
     *
     * @throws RelationNotSelected when the delivery was not selected
     */
    public function hasAnswer(): bool;

    /**
     * Whether another member than the viewer has not read it.
     *
     * @return bool
     *
     * @throws RelationNotSelected when the delivery was not selected
     */
    public function awaitsOthers(): bool;

    /**
     * The actors who still have to read it.
     *
     * @return list<string>
     *
     * @throws RelationNotSelected when who still has to read it was not selected
     */
    public function awaitedReaderIds(): array;

    /**
     * The message this one replies to; none when it replies to none, or to one that is gone.
     *
     * @return Option<MessageContract>
     *
     * @throws RelationNotSelected when the quotes were not selected
     */
    public function quotedMessage(): Option;

    /**
     * The files given with the message.
     *
     * @return Collection<int, covariant UploadContract>
     *
     * @throws RelationNotSelected when the files were not selected
     */
    public function attachedUploads(): Collection;

    /**
     * The reactions actors gave the message.
     *
     * @return Collection<int, covariant MessageReactionContract>
     *
     * @throws RelationNotSelected when the reactions were not selected
     */
    public function givenReactions(): Collection;

    /**
     * Whether the actor put a reaction on the message, whichever it is.
     *
     * @param  string  $actorId
     * @return bool
     *
     * @throws RelationNotSelected when the reactions were not selected
     */
    public function hasReactionOf(string $actorId): bool;
}
