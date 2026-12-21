<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Contracts;

use App\Engine\Domains\Exceptions\RelationNotSelected;
use App\Engine\Options\Option;
use Illuminate\Support\Collection;

/**
 * A message with what it says, as other domains get it. An actor who reads it has opened it.
 */
interface MessageContract extends MessageHeader
{
    /**
     * What the message says, in Markdown.
     */
    public string $body { get; }

    /**
     * Whether the writer asked for an answer.
     */
    public bool $requestsAnswer { get; }

    /**
     * The version of its text, one higher each time the text changes.
     */
    public int $version { get; }

    /**
     * The message this one replies to; none when it replies to none.
     *
     * @var Option<string>
     */
    public Option $repliesToMessageId { get; }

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
}
