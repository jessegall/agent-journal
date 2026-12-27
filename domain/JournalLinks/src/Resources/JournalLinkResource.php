<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Attributes\RelatedResourceOf;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use Domain\JournalLinks\Enums\JournalLinkRole;
use Domain\JournalLinks\Enums\JournalLinkStatus;
use Domain\JournalLinks\Models\LinkChange;
use Domain\JournalLinks\Models\LinkedMessage;
use Domain\JournalLinks\Models\RemoteMember;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A chat shared with another journal as it is sent out, without anything of its key.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class JournalLinkResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  Option<string>  $inboxId
     * @param  string  $actorId
     * @param  Option<string>  $hostLinkId
     * @param  JournalLinkRole  $role
     * @param  JournalLinkStatus  $state
     * @param  string  $journalName
     * @param  Option<string>  $address
     * @param  Option<string>  $keyDigest  names the key; it is never sent out
     * @param  Option<string>  $keyReference  names the sealed key; it is never sent out
     * @param  Option<string>  $codeDigest  names the code while the journal joins; it is never sent out
     * @param  list<string>  $knownTypes
     * @param  int  $lastNumber
     * @param  int  $deliveredNumber
     * @param  int  $receivedNumber
     * @param  int  $failedTries
     * @param  bool  $isWorkAllowed
     * @param  Option<string>  $lastContactAt
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  Collection<int, LinkChangeResource>  $linkChanges
     * @param  Collection<int, LinkedMessageResource>  $linkedMessages
     * @param  Collection<int, RemoteMemberResource>  $members
     */
    public function __construct(
        public readonly string $id,
        public readonly Option $inboxId,
        public readonly string $actorId,
        public readonly Option $hostLinkId,
        public readonly JournalLinkRole $role,
        public readonly JournalLinkStatus $state,
        public readonly string $journalName,
        public readonly Option $address,
        #[Hidden]
        public readonly Option $keyDigest,
        #[Hidden]
        public readonly Option $keyReference,
        #[Hidden]
        public readonly Option $codeDigest,
        public readonly array $knownTypes,
        public readonly int $lastNumber,
        public readonly int $deliveredNumber,
        public readonly int $receivedNumber,
        public readonly int $failedTries,
        public readonly bool $isWorkAllowed,
        public readonly Option $lastContactAt,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        #[RelatedResourceOf(LinkChange::class)]
        #[DataCollectionOf(LinkChangeResource::class)]
        public readonly Collection $linkChanges,
        #[RelatedResourceOf(LinkedMessage::class)]
        #[DataCollectionOf(LinkedMessageResource::class)]
        public readonly Collection $linkedMessages,
        #[RelatedResourceOf(RemoteMember::class)]
        #[DataCollectionOf(RemoteMemberResource::class)]
        public readonly Collection $members,
    ) {}
}
