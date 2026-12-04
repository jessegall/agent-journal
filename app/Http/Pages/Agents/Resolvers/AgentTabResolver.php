<?php

declare(strict_types=1);

namespace App\Http\Pages\Agents\Resolvers;

use App\Http\Pages\Resolver;
use App\Http\Requests\Agents\AgentsRequest;

/**
 * The tab the address opens the agent beside the list at, General when it names none.
 *
 * @extends Resolver<string>
 */
final class AgentTabResolver extends Resolver
{
    public function __construct(private readonly AgentsRequest $request) {}

    public function resolve(): string
    {
        return $this->request->chosenTab();
    }
}
