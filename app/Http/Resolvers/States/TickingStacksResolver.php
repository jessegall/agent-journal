<?php

declare(strict_types=1);

namespace App\Http\Resolvers\States;

use App\Agents\Models\AgentStackRecord;
use App\Resolvers\Agents\AgentStackRecordResolver;
use App\States\Dtos\Support\TickingStackSelection;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Many;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use Illuminate\Database\Eloquent\Collection;

/**
 * The next batch of open stacks that hold a ticking frame, oldest first, from a stack id on.
 *
 * @extends AbstractResolver<Collection<int, AgentStackRecord>>
 */
final class TickingStacksResolver extends AbstractResolver
{
    /**
     * @param  AgentStackRecordResolver<Collection<int, AgentStackRecord>>  $stacks
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many, Scoped(AgentStackRecordResolver::TICKING_OPEN_BATCH_FROM)]
        private readonly AgentStackRecordResolver $stacks,

    ) {}

    /**
     * The resolver of at most this many ticking stacks from the stack id on.
     */
    public static function from(string $stackId, int $limit): self
    {
        $selection = new TickingStackSelection($stackId, $limit);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context);
    }

    /**
     * @return Collection<int, AgentStackRecord>
     */
    protected function resolveValue(): Collection
    {
        return $this->stacks->resolve();
    }
}
