<?php

declare(strict_types=1);

namespace App\Inboxes\Commands\OpenInbox;

use App\Actors\ActorReference;
use App\Bus\Attributes\ReadsOneSnapshot;
use App\Bus\Attributes\ReceiptPartition;
use App\Bus\Command;

/**
 * Opens the inbox of exactly these members, or finds the one they already have; returns its id. A title is only what a
 * new inbox is shown as: it never makes a second inbox, never renames one and never parts the receipt.
 *
 * When the exact address is absent, the choice of an existing inbox reads its unlocked membership rows.
 *
 * @extends Command<string>
 */
#[ReadsOneSnapshot]
#[ReceiptPartition(['members'])]
final readonly class OpenInboxCommand extends Command
{
    /**
     * @param  list<ActorReference>  $members
     */
    public function __construct(public array $members, public string|null $title = null) {}
}
