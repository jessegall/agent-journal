<?php

declare(strict_types=1);

namespace Domain\Integrations\Resolvers;

use App\Actors\ActorReference;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use Domain\Integrations\Dtos\Support\ProviderAccountSelection;
use Domain\Integrations\Enums\IntegrationProvider;
use Domain\Integrations\Models\IntegrationAccount;
use PhpOption\Option;

/**
 * The owner's GitHub account; none when no account is connected.
 *
 * @extends AbstractResolver<Option<IntegrationAccount>>
 */
final class ConnectedGithubAccountResolver extends AbstractResolver
{
    /**
     * @param  IntegrationAccountResolver<Option<IntegrationAccount>>  $account
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Scoped(IntegrationAccountResolver::OWNED_BY), Scoped(IntegrationAccountResolver::OF)]
        private readonly IntegrationAccountResolver $account,

    ) {}

    /**
     * The resolver of the owner's GitHub account.
     */
    public static function of(ActorReference $owner): self
    {
        $selection = new ProviderAccountSelection($owner, IntegrationProvider::Github);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context);
    }

    /**
     * @return Option<IntegrationAccount>
     */
    protected function resolveValue(): Option
    {
        return $this->account->resolve();
    }
}
