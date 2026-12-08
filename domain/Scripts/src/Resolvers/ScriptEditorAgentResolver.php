<?php

declare(strict_types=1);

namespace Domain\Scripts\Resolvers;

use App\Agents\Models\Agent;
use App\Resolvers\Agents\AgentResolver;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use Domain\Scripts\Dtos\Support\EditorSource;
use PhpOption\Option;

/** @extends AbstractResolver<Option<Agent>> */
final class ScriptEditorAgentResolver extends AbstractResolver
{
    /**
     * @param  AgentResolver<Option<Agent>>  $agent
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Load('currentScriptEditorBinding')]
        #[Scoped(AgentResolver::EDITING_SCRIPT, source: new Bind('key', 'selection'), owner: new Bind('ownerId', 'selection'))]
        private readonly AgentResolver $agent,

    ) {}

    public static function forSource(string $key, string $ownerId): self
    {
        $selection = new EditorSource($key, $ownerId);
        $context = ResolverContext::of(['selection' => $selection]);
        $readers = ResolverFactory::readersFor(self::class, $context);

        /** @var AgentResolver<Option<Agent>> $agent */
        $agent = $readers['agent'];

        return new self($agent);
    }

    protected function resolveValue(): Option
    {
        return $this->agent->resolve();
    }
}
