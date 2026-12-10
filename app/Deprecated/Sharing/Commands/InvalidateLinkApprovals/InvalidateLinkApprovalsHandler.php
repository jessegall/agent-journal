<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Commands\InvalidateLinkApprovals;

use App\Deprecated\Resolvers\Sharing\ShareResolver;
use App\Deprecated\Sharing\Commands\Support\SharingCommandHandler;
use App\Deprecated\Sharing\Models\Share;
use App\Deprecated\Support\Resolver\Attributes\Load;
use App\Deprecated\Support\Resolver\Attributes\Lock;
use App\Deprecated\Support\Resolver\Attributes\Many;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use App\Deprecated\Sharing\Commands\InvalidateLinkApprovals\InvalidateLinkApprovalsCommand;

/**
 * Ends each share member's approval that rested on the removed link.
 *
 * @deprecated
 */
final readonly class InvalidateLinkApprovalsHandler extends SharingCommandHandler
{
    /**
     * @param  ShareResolver<Collection<int, Share>>  $shares
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many, Lock, Load('members')]
        private ShareResolver $shares,

    ) {}

    public function handle(InvalidateLinkApprovalsCommand $command): void
    {
        $at = CarbonImmutable::now();

        foreach ($this->shares->withMemberOnLink($command->linkId)->acrossProjects()->resolve() as $share) {
            foreach ($share->members as $member) {
                if ($member->restsOnApprovedLink($command->linkId)) {
                    $member->invalidateAt($at);
                }
            }
        }
    }
}
