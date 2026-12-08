<?php

declare(strict_types=1);

namespace App\Resolvers\Access;

use App\Access\Models\User;
use App\Actors\Dtos\Support\PresenceSelection;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Many;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use Illuminate\Support\Collection;

/**
 * The users among the selection's ids present at its moment, seen within its window.
 *
 * @extends AbstractResolver<Collection<int, User>>
 */
final class PresentUserResolver extends AbstractResolver
{
    /**
     * @param  UserResolver<Collection<int, User>>  $users
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many, Bind('ids'), Scoped(UserResolver::PRESENT_AT)]
        private readonly UserResolver $users,

    ) {}

    /**
     * The resolver of the users present for the selection.
     */
    public static function of(PresenceSelection $selection): self
    {
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context);
    }

    /**
     * @return Collection<int, User>
     */
    protected function resolveValue(): Collection
    {
        return $this->users->resolve();
    }
}
