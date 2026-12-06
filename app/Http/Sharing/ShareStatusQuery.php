<?php

declare(strict_types=1);

namespace App\Http\Sharing;

use App\Resolvers\Sharing\ShareMemberResolver;
use App\Resolvers\Sharing\ShareResolver;
use App\Support\Data\RecordIdentity;

/**
 * Reads whether a record is public from the live shares: as their root, or as an approved member of their current
 * scope.
 */
final readonly class ShareStatusQuery
{
    public function isPubliclyShared(RecordIdentity $record): bool
    {
        return ShareResolver::liveFor($record)->optional()->resolve()->isDefined() || ShareMemberResolver::isApprovedInLiveShare($record)->resolve();
    }
}
