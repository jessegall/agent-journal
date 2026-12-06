<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\ProjectChatMark;

use App\Bus\Attributes\ReadsOneSnapshot;
use App\Support\Data\RecordIdentity;
use Domain\Chat\ChatCommand;
use Domain\Chat\Dtos\MarkChange;

/**
 * Shows one change of a chat mark in the chat its fact named; only the chat domain's own mark listener runs it.
 *
 * @extends ChatCommand<RecordIdentity>
 */
#[ReadsOneSnapshot]
final readonly class ProjectChatMarkCommand extends ChatCommand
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
