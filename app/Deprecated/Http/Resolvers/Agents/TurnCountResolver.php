<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Resolvers\Agents;

use App\Agents\Models\AgentSession;
use App\Deprecated\Records\Dtos\Support\MomentSelection;
use App\Deprecated\Resolvers\Agents\AgentSessionResolver;
use App\Deprecated\Support\Resolver\AbstractResolver;
use App\Deprecated\Support\Resolver\Attributes\Many;
use App\Deprecated\Support\Resolver\ResolverContext;
use App\Deprecated\Support\Resolver\ResolverFactory;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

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

        #[Many]
        private readonly AgentSessionResolver $sessions,

        // ----------[ Dependencies ]----------

        private readonly MomentSelection $page,

    ) {}

    /**
     * The resolver of the turns taken since the moment.
     */
    public static function since(CarbonImmutable $moment): self
    {
        $selection = new MomentSelection($moment);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context, ['page' => $selection]);
    }

    protected function resolveValue(): int
    {
        return (int) $this->sessions->countingTurnsSince($this->page->moment)->resolve()->sum('turns_since');
    }
}
