<?php

declare(strict_types=1);

namespace App\Resolvers\Sharing;

use App\Sharing\Models\ShareInstallation;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use PhpOption\Option;

/**
 * Whether a sharing supervisor holds the installation under an unexpired run lease.
 *
 * @extends AbstractResolver<bool>
 */
final class LiveShareRunResolver extends AbstractResolver
{
    /**
     * @param  ShareInstallationResolver<Option<ShareInstallation>>  $installation
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Scoped(ShareInstallationResolver::LIVE_RUN)]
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
        return $this->installation->exists();
    }
}
