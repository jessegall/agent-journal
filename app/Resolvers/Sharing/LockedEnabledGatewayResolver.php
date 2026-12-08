<?php

declare(strict_types=1);

namespace App\Resolvers\Sharing;

use App\Records\Dtos\Support\IdSelection;
use App\Sharing\Models\ShareGatewayConfiguration;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use PhpOption\Option;

/**
 * The enabled gateway configuration of this id, locked for a change; none when it is missing or disabled.
 *
 * @extends AbstractResolver<Option<ShareGatewayConfiguration>>
 */
final class LockedEnabledGatewayResolver extends AbstractResolver
{
    /**
     * @param  ShareGatewayConfigurationResolver<Option<ShareGatewayConfiguration>>  $configuration
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Bind('id'), Lock, Scoped(ShareGatewayConfigurationResolver::ENABLED)]
        private readonly ShareGatewayConfigurationResolver $configuration,

    ) {}

    /**
     * The resolver of the enabled gateway configuration of this id.
     */
    public static function withId(string $id): self
    {
        $selection = new IdSelection($id);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context);
    }

    /**
     * @return Option<ShareGatewayConfiguration>
     */
    protected function resolveValue(): Option
    {
        return $this->configuration->resolve();
    }
}
