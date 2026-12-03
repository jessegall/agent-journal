<?php

declare(strict_types=1);

namespace App\Sharing\Queries;

use App\Sharing\Contracts\ShareStatusQuery as ShareStatusResolverContract;
use App\Sharing\Models\Share;
use App\Sharing\Models\ShareMember;
use App\Support\Data\RecordIdentity;

/**
 * Reads whether a record is public from the live shares: as their root, or as an approved member of their current
 * scope.
 */
final readonly class ShareStatusQuery implements ShareStatusResolverContract
{
    public function isPubliclyShared(RecordIdentity $record): bool
    {
        return Share::findLiveFor($record)->isDefined() || ShareMember::isApprovedInLiveShare($record);
    }
}
