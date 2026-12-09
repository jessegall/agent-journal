<?php

declare(strict_types=1);

namespace App\Sharing\Commands\ReadShare;

use App\Bus\Attributes\CommandEntryAttribute;
use App\Bus\Attributes\HandledBy;
use App\Bus\Attributes\NeedsOneSnapshot;
use App\Bus\Enums\CommandEntry;
use App\Sharing\SharingCommand;
use App\Sharing\Support\SharedPage;

/**
 * One public read of a share, run by the system for the share bridge: the permit it was given, the path from the
 * shared record, where a page of children goes on, and whether only the head is wanted. The approved links, record
 * contents and related records are read without locking each row.
 *
 * @extends SharingCommand<SharedPage>
 */
#[NeedsOneSnapshot]
#[HandledBy(ReadShareHandler::class)]
#[CommandEntryAttribute(CommandEntry::ShareGateway, 'share read')]
final readonly class ReadShareCommand extends SharingCommand
{
    public function __construct(
        public string $permitReference,
        public string $path,
        public string|null $cursor,
        public bool $isHead,
    ) {}
}
