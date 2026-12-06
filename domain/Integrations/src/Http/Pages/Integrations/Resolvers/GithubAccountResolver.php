<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Pages\Integrations\Resolvers;

use App\Actors\Contracts\CurrentActor;
use App\Http\Pages\PageDataResolver;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Resolvers\IntegrationAccountResolver;
use Illuminate\Container\Attributes\Scoped;

/**
 * @extends PageDataResolver<IntegrationAccount|null>
 */
#[Scoped]
final class GithubAccountResolver extends PageDataResolver
{
    public function __construct(private readonly CurrentActor $actors) {}

    protected function resolveValue(): IntegrationAccount|null
    {
        return once(fn () => IntegrationAccountResolver::githubFor($this->actors->actor())->optional()->resolve()->getOrElse(null));
    }
}
