<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\UpdateChatMark;

use App\Deprecated\Bus\Attributes\NeedsOneSnapshot;
use App\Deprecated\Support\Data\RecordIdentity;
use Domain\Chat\ChatCommand;
use Domain\Chat\Dtos\MarkChange;

/**
 * Brings one chat's copy of a mark up to date with a change; only the chat domain's own mark listener runs it.
 *
 * @extends ChatCommand<RecordIdentity>
 *
 * @deprecated
 */
#[NeedsOneSnapshot]
final readonly class UpdateChatMarkCommand extends ChatCommand
{
    public function __construct(public MarkChange $change) {}

    /**
     * The record the change is about.
     */
    public function source(): RecordIdentity
    {
        return $this->change->source;
    }

    /**
     * The inbox of the chat the change is shown in.
     */
    public function inboxId(): string
    {
        return $this->change->chatId();
    }
}
