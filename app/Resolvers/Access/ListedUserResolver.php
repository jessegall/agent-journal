<?php

declare(strict_types=1);

namespace App\Resolvers\Access;

use App\Access\Models\User;
use App\Records\Dtos\Support\RecordIdSelection;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Many;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use Illuminate\Support\Collection;

/**
 * The users among these ids, in id order; an id no user has is left out.
 *
 * @extends AbstractResolver<Collection<int, User>>
 */
final class ListedUserResolver extends AbstractResolver
{
    /**
     * @param  UserResolver<Collection<int, User>>  $users
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many, Bind('ids'), Scoped(UserResolver::BY_ID)]
        private readonly UserResolver $users,

    ) {}

    /**
     * The resolver of the users among these ids.
     *
     * @param  list<string>  $ids
     */
    public static function among(array $ids): self
    {
        $selection = new RecordIdSelection($ids);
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
