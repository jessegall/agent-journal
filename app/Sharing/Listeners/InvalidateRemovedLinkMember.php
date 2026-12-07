<?php

declare(strict_types=1);

namespace App\Sharing\Listeners;

use App\Bus\Attributes\Listeners\InCommandTransaction;
use App\Bus\Contracts\Events\Listener;
use App\Records\Events\LinkRemoved;
use App\Resolvers\Sharing\ShareResolver;
use App\Sharing\Models\Share;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Resolve;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\PredicateScope;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;

// ----------[ Scopes ]----------

#[Scoped(Share::class, [
    new PredicateScope('withMemberOnLink', new Bind('linkId')),
    new PredicateScope('acrossProjects'),
])]

// ----------[ Attributes ]----------

#[InCommandTransaction]

/**
 * Ends the share approvals that rested on a removed link, in the transaction that removed it, so a rolled-back
 * removal leaves them approved.
 */
final readonly class InvalidateRemovedLinkMember implements Listener
{
    /**
     * @param  ShareResolver<Collection<int, Share>>  $shares
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolve(Resolve::COLLECTION), Lock, Load('members')]
        private ShareResolver $shares,

    ) {}

    public function handle(LinkRemoved $event): void
    {
        $at = CarbonImmutable::now();

        foreach ($this->shares->resolve() as $share) {
            foreach ($share->members as $member) {
                if ($member->restsOnApprovedLink($event->linkId)) {
                    $member->invalidateAt($at);
                }
            }
        }
    }
}
