<?php

declare(strict_types=1);

namespace App\Resolvers\Sharing;

use App\Records\Dtos\Support\IdSelection;
use App\Sharing\Models\Share;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use PhpOption\Option;

/**
 * The unexpired proposal of this id, locked for a change; none when there is no such proposal.
 *
 * @extends AbstractResolver<Option<Share>>
 */
final class LockedProposalResolver extends AbstractResolver
{
    /**
     * @param  ShareResolver<Option<Share>>  $proposal
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Bind('id'), Lock, Scoped(ShareResolver::PROPOSED_NOW)]
        private readonly ShareResolver $proposal,

    ) {}

    /**
     * The resolver of the unexpired proposal of this id.
     */
    public static function withId(string $id): self
    {
        $selection = new IdSelection($id);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context);
    }

    /**
     * @return Option<Share>
     */
    protected function resolveValue(): Option
    {
        return $this->proposal->resolve();
    }
}
