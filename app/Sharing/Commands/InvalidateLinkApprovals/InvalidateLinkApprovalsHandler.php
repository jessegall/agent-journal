<?php

declare(strict_types=1);

namespace App\Sharing\Commands\InvalidateLinkApprovals;

use App\Resolvers\Sharing\ShareResolver;
use App\Sharing\Commands\Support\SharingCommandHandler;
use App\Sharing\Models\Share;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Many;
use App\Support\Resolver\Attributes\Scoped;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Ends each share member's approval that rested on the removed link.
 */
final readonly class InvalidateLinkApprovalsHandler extends SharingCommandHandler
{
    /**
     * @param  ShareResolver<Collection<int, Share>>  $shares
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many, Lock, Load('members'), Scoped(ShareResolver::WITH_MEMBER_ON_LINK, ShareResolver::ACROSS_PROJECTS)]
        private ShareResolver $shares,

    ) {}

    public function handle(InvalidateLinkApprovalsCommand $command): void
    {
        $at = CarbonImmutable::now();

        foreach ($this->shares->resolve() as $share) {
            foreach ($share->members as $member) {
                if ($member->restsOnApprovedLink($command->linkId)) {
                    $member->invalidateAt($at);
                }
            }
        }
    }
}
