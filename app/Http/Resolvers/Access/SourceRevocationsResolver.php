<?php

declare(strict_types=1);

namespace App\Http\Resolvers\Access;

use App\Access\Dtos\Support\RevocationSelection;
use App\Access\Models\PermissionRevocation;
use App\Resolvers\Access\PermissionRevocationResolver;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Many;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use Illuminate\Database\Eloquent\Collection;

/**
 * The revocations made against one source of permissions, in the order they were made.
 *
 * @extends AbstractResolver<Collection<int, PermissionRevocation>>
 */
final class SourceRevocationsResolver extends AbstractResolver
{
    /**
     * @param  PermissionRevocationResolver<Collection<int, PermissionRevocation>>  $revocations
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many, Scoped(PermissionRevocationResolver::OF_SOURCE, PermissionRevocationResolver::OLDEST_FIRST)]
        private readonly PermissionRevocationResolver $revocations,

    ) {}

    /**
     * The resolver of the revocations of the source.
     */
    public static function of(string $source): self
    {
        $selection = new RevocationSelection($source);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context);
    }

    /**
     * @return Collection<int, PermissionRevocation>
     */
    protected function resolveValue(): Collection
    {
        return $this->revocations->resolve();
    }
}
