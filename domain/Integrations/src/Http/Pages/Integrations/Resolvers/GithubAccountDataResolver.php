<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Pages\Integrations\Resolvers;

use App\Deprecated\Actors\Contracts\CurrentActor;
use App\Deprecated\Http\Pages\PageDataResolver;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Resolvers\ConnectedGithubAccountResolver;
use Illuminate\Container\Attributes\Scoped;

/**
 * @extends PageDataResolver<IntegrationAccount|null>
 */
#[Scoped]
final class GithubAccountDataResolver extends PageDataResolver
{
    public function __construct(private readonly CurrentActor $actors) {}

    protected function resolveValue(): IntegrationAccount|null
    {
        return once(fn () => ConnectedGithubAccountResolver::of($this->actors->actor())->resolve()->getOrElse(null));
    }
}
