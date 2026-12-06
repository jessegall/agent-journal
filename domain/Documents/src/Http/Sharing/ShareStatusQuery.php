<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Sharing;

use App\Resolvers\Sharing\ShareMemberResolver;
use App\Resolvers\Sharing\ShareResolver;
use App\Support\Data\RecordIdentity;
use App\Support\Resolver\Attributes\Resolver;

/**
 * Reads whether a record is public from the live shares: as their root, or as an approved member of their current
 * scope.
 */
final readonly class ShareStatusQuery
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private ShareResolver $share,

        #[Resolver]
        private ShareMemberResolver $member,

    ) {}

    public function isPubliclyShared(RecordIdentity $record): bool
    {
        return $this->share->liveFor($record)->optional()->resolve()->isDefined() || $this->member->isApprovedInLiveShare($record)->resolve();
    }
}
