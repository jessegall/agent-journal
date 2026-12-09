<?php

declare(strict_types=1);

namespace App\Http\Resolvers\Agents;

use App\Agents\Models\AgentSession;
use App\Records\Dtos\Support\MomentSelection;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Many;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;

/**
 * How many turns every agent took since a moment, summed over the sessions that took them.
 *
 * @extends AbstractResolver<int>
 */
final class TurnCountResolver extends AbstractResolver
{
    /**
     * @param  AgentSessionResolver<Collection<int, AgentSession>>  $sessions
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many, Scoped(AgentSessionResolver::COUNTING_TURNS_SINCE)]
        private readonly AgentSessionResolver $sessions,

    ) {}

    /**
     * The resolver of the turns taken since the moment.
     */
    public static function since(CarbonImmutable $moment): self
    {
        $selection = new MomentSelection($moment);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context);
    }

    protected function resolveValue(): int
    {
        return (int) $this->sessions->resolve()->sum('turns_since');
    }
}
