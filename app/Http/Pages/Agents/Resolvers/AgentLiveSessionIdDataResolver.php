<?php

declare(strict_types=1);

namespace App\Http\Pages\Agents\Resolvers;

use App\Http\Pages\PageDataResolver;
use App\Http\Requests\Agents\AgentsRequest;
use Illuminate\Container\Attributes\Scoped;

/**
 * The id of the agent's newest running session; none when it runs none.
 *
 * @extends PageDataResolver<string|null>
 */
#[Scoped]
final class AgentLiveSessionIdDataResolver extends PageDataResolver
{
    public function __construct(private readonly AgentsRequest $request) {}

    protected function resolveValue(): string|null
    {
        return NewestRunningSessionResolver::of($this->request->targetId())->resolve()->getOrElse(null)?->id;
    }
}
