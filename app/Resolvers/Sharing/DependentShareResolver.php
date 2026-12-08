<?php

declare(strict_types=1);

namespace App\Resolvers\Sharing;

use App\Sharing\Dtos\Support\GatewayConfigurationSelection;
use App\Sharing\Models\Share;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Many;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use Illuminate\Support\Collection;

/**
 * The open shares a gateway configuration serves, oldest first, as many as can be live at once.
 *
 * @extends AbstractResolver<list<Share>>
 */
final class DependentShareResolver extends AbstractResolver
{
    /**
     * @param  ShareResolver<Collection<int, Share>>  $shares
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many, Scoped(ShareResolver::DEPENDING_ON)]
        private readonly ShareResolver $shares,

    ) {}

    /**
     * The resolver of the shares that depend on this configuration.
     */
    public static function of(string $configurationId): self
    {
        $selection = new GatewayConfigurationSelection($configurationId);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context);
    }

    /**
     * @return list<Share>
     */
    protected function resolveValue(): array
    {
        return array_values($this->shares->resolve()->all());
    }
}
