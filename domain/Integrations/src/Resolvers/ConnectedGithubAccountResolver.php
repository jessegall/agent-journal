<?php

declare(strict_types=1);

namespace Domain\Integrations\Resolvers;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Support\Resolver\AbstractResolver;
use App\Deprecated\Support\Resolver\Attributes\Optional;
use App\Deprecated\Support\Resolver\ResolverContext;
use App\Deprecated\Support\Resolver\ResolverFactory;
use Domain\Integrations\Dtos\Support\ProviderAccountSelection;
use Domain\Integrations\Enums\IntegrationProvider;
use Domain\Integrations\Models\IntegrationAccount;
use PhpOption\Option;

/**
 * The owner's GitHub account; none when no account is connected.
 *
 * @extends AbstractResolver<Option<IntegrationAccount>>
 *
 * @deprecated
 */
final class ConnectedGithubAccountResolver extends AbstractResolver
{
    /**
     * @param  IntegrationAccountResolver<Option<IntegrationAccount>>  $account
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional]
        private readonly IntegrationAccountResolver $account,

        // ----------[ Dependencies ]----------

        private readonly ProviderAccountSelection $page,

    ) {}

    /**
     * The resolver of the owner's GitHub account.
     */
    public static function of(ActorReference $owner): self
    {
        $selection = new ProviderAccountSelection($owner, IntegrationProvider::Github);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context, ['page' => $selection]);
    }

    /**
     * @return Option<IntegrationAccount>
     */
    protected function resolveValue(): Option
    {
        return $this->account->ownedBy($this->page->actor)->of($this->page->provider)->resolve();
    }
}
