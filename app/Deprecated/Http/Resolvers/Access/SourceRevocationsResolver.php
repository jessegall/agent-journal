<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Resolvers\Access;

use App\Deprecated\Access\Dtos\Support\RevocationSelection;
use App\Deprecated\Access\Models\PermissionRevocation;
use App\Deprecated\Resolvers\Access\PermissionRevocationResolver;
use App\Deprecated\Support\Resolver\AbstractResolver;
use App\Deprecated\Support\Resolver\Attributes\Many;
use App\Deprecated\Support\Resolver\ResolverContext;
use App\Deprecated\Support\Resolver\ResolverFactory;
use Illuminate\Support\Collection;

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

        #[Many]
        private readonly PermissionRevocationResolver $revocations,

        // ----------[ Dependencies ]----------

        private readonly RevocationSelection $page,

    ) {}

    /**
     * The resolver of the revocations of the source.
     */
    public static function of(string $source): self
    {
        $selection = new RevocationSelection($source);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context, ['page' => $selection]);
    }

    /**
     * @return Collection<int, PermissionRevocation>
     */
    protected function resolveValue(): Collection
    {
        return $this->revocations->ofSource($this->page->source)->oldestFirst()->resolve();
    }
}
