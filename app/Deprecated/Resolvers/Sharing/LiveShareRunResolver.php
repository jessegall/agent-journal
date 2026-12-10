<?php

declare(strict_types=1);

namespace App\Deprecated\Resolvers\Sharing;

use App\Deprecated\Sharing\Models\ShareInstallation;
use App\Deprecated\Support\Resolver\AbstractResolver;
use App\Deprecated\Support\Resolver\Attributes\Optional;
use App\Deprecated\Support\Resolver\ResolverContext;
use App\Deprecated\Support\Resolver\ResolverFactory;
use PhpOption\Option;
use App\Deprecated\Resolvers\Sharing\ShareInstallationResolver;

/**
 * Whether a sharing supervisor holds the installation under an unexpired run lease.
 *
 * @extends AbstractResolver<bool>
 *
 * @deprecated
 */
final class LiveShareRunResolver extends AbstractResolver
{
    /**
     * @param  ShareInstallationResolver<Option<ShareInstallation>>  $installation
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional]
        private readonly ShareInstallationResolver $installation,

    ) {}

    /**
     * The resolver of whether a run holds the lease now.
     */
    public static function now(): self
    {
        return ResolverFactory::build(self::class, ResolverContext::of([]));
    }

    protected function resolveValue(): bool
    {
        return $this->installation->liveRun()->exists();
    }
}
