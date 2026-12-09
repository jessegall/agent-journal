<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Pages\Documents\Resolvers\Concerns;

use App\Resolvers\Sharing\ShareResolver;
use App\Support\Data\RecordIdentity;

/**
 * Reads whether a record is public from the live shares: as their root, or as an approved member of their current
 * scope.
 */
trait ResolvesShareStatus
{
    private static function isPubliclyShared(RecordIdentity $record): bool
    {
        $live = ShareResolver::liveFor($record)->optional()->resolve();

        return $live->isDefined() || ShareResolver::isApprovedMember($record)->resolve();
    }
}
