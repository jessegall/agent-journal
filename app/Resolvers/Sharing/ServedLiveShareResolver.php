<?php

declare(strict_types=1);

namespace App\Resolvers\Sharing;

use App\Sharing\Dtos\Support\GatewayConfigurationSelection;
use App\Sharing\Models\Share;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use PhpOption\Option;

/**
 * Whether any live, unexpired share is served by the gateway configuration.
 *
 * @extends AbstractResolver<bool>
 */
final class ServedLiveShareResolver extends AbstractResolver
{
    /**
     * @param  ShareResolver<Option<Share>>  $share
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Scoped(ShareResolver::LIVE_NOW), Scoped(ShareResolver::SERVED_BY)]
        private readonly ShareResolver $share,

    ) {}

    /**
     * The resolver of whether the configuration serves a live share.
     */
    public static function on(string $configurationId): self
    {
        $selection = new GatewayConfigurationSelection($configurationId);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context);
    }

    protected function resolveValue(): bool
    {
        return $this->share->exists();
    }
}
