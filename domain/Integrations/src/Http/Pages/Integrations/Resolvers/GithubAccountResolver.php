<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Pages\Integrations\Resolvers;

use App\Actors\Contracts\CurrentActor;
use App\Http\Pages\Resolver;
use Domain\Integrations\Models\IntegrationAccount;
use Illuminate\Container\Attributes\Scoped;

/**
 * @extends Resolver<IntegrationAccount|null>
 */
#[Scoped]
final class GithubAccountResolver extends Resolver
{
    public function __construct(private readonly CurrentActor $actors) {}

    protected function resolveValue(): IntegrationAccount|null
    {
        return once(fn () => IntegrationAccount::findGithubOf($this->actors->actor()));
    }
}
