<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\ProjectChatMark;

use App\Bus\Attributes\ReadsOneSnapshot;
use App\Bus\Command;
use App\Support\Data\RecordIdentity;
use Domain\Chat\Dtos\MarkChange;

/**
 * Shows one change of a chat mark in the chat its fact named; only the chat domain's own mark listener runs it.
 *
 * @extends Command<RecordIdentity|null>
 */
#[ReadsOneSnapshot]
final readonly class ProjectChatMarkCommand extends Command
{
    public function __construct(public MarkChange $change) {}
}
