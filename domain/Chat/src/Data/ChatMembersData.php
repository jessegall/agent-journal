<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The current members of a chat and what the viewer may do with that membership.
 *
 * @deprecated
 */
#[TypeScript]
final class ChatMembersData extends Data
{
    /**
     * @param  list<ParticipantData>  $participants
     */
    public function __construct(
        #[DataCollectionOf(ParticipantData::class)]
        public readonly array $participants,
        public readonly bool $canEditParticipants,
        public readonly ChatCapabilitiesData $capabilities,
    ) {}
}
