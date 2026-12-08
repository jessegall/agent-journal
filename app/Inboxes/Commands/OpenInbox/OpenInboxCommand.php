<?php

declare(strict_types=1);

namespace App\Inboxes\Commands\OpenInbox;

use App\Actors\ActorReference;
use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Bus\Attributes\ReadsOneSnapshot;
use App\Bus\Attributes\ReceiptPartition;
use App\Data\Attributes\Rules\DistinctList;
use App\Inboxes\Dtos\InboxMemberGroup;
use App\Inboxes\InboxCommand;
use App\Inboxes\Policies\InboxPolicy;
use App\Support\Data\RecordIdentity;
use Spatie\LaravelData\Attributes\Validation\Min;

/**
 * Opens the inbox of exactly these members, or finds the one they already have; returns its id. A title is only what a
 * new inbox is shown as: it never makes a second inbox, never renames one and never parts the receipt. When the exact
 * address is absent, the choice of an existing inbox reads its unlocked membership rows.
 *
 * @extends InboxCommand<RecordIdentity>
 */
#[ReadsOneSnapshot]
#[ReceiptPartition(['members'])]
#[HandledBy(OpenInboxHandler::class)]
#[Authorize(InboxPolicy::class, AccessType::Create, argument: 'members')]
final readonly class OpenInboxCommand extends InboxCommand
{
    /**
     * @param  list<ActorReference>  $members
     */
    public function __construct(
        #[Min(1), DistinctList]
        public array $members,
        public string|null $title = null,
    ) {}

    /**
     * The members as one group, each once; refused when none is given or one is named twice.
     */
    public function memberGroup(): InboxMemberGroup
    {
        return InboxMemberGroup::of($this->members);
    }
}
