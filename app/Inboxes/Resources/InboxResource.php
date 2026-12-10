<?php

declare(strict_types=1);

namespace App\Inboxes\Resources;

use App\Inboxes\Models\InboxMemberSet;
use App\Messages\Resources\MessageResource;
use App\Messages\Resources\UploadResource;
use App\Models\Support\Attributes\RelatedResourceOf;
use App\Models\Support\RelatedResource;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * An inbox as it is sent out: the one value the model gives through asResource().
 *
 * @deprecated
 */
#[TypeScript]
class InboxResource extends Resource
{
    /**
     * @param  Collection<int, InboxMemberResource>  $activeMembers
     * @param  RelatedResource<InboxMemberSetResource>  $memberSet
     * @param  Collection<int, InboxMemberResource>  $members
     * @param  Collection<int, MessageResource>  $messages
     * @param  Collection<int, UploadResource>  $uploads
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string|null $name,
        public readonly string $label,
        public readonly bool $forwardsMembers,
        public readonly int $lastMessageNumber,
        public readonly CarbonImmutable|null $createdAt = null,
        public readonly CarbonImmutable|null $updatedAt = null,
        #[DataCollectionOf(InboxMemberResource::class)]
        public readonly Collection $activeMembers = new Collection(),
        #[RelatedResourceOf(InboxMemberSet::class)]
        public readonly RelatedResource $memberSet = new RelatedResource(),
        #[DataCollectionOf(InboxMemberResource::class)]
        public readonly Collection $members = new Collection(),
        #[DataCollectionOf(MessageResource::class)]
        public readonly Collection $messages = new Collection(),
        #[DataCollectionOf(UploadResource::class)]
        public readonly Collection $uploads = new Collection(),
    ) {}
}
