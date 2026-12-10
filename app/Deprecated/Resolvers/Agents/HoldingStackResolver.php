<?php

declare(strict_types=1);

namespace App\Deprecated\Resolvers\Agents;

use App\Agents\Models\AgentStackRecord;
use App\Deprecated\Resolvers\Dtos\Support\StateTypeSelection;
use App\Deprecated\States\Data\StackTarget;
use App\Deprecated\Support\Resolver\AbstractResolver;
use App\Deprecated\Support\Resolver\Attributes\Many;
use App\Deprecated\Support\Resolver\ResolverContext;
use App\Deprecated\Support\Resolver\ResolverFactory;
use Illuminate\Support\Collection;
use App\Deprecated\Resolvers\Agents\AgentStackRecordResolver;

/**
 * The targets of every active stack whose session runs and that holds a frame of one of the state types, of any
 * agent: the stacks a fact reaches because one of their states listens for it.
 *
 * @extends AbstractResolver<list<StackTarget>>
 *
 * @deprecated
 */
final class HoldingStackResolver extends AbstractResolver
{
    /**
     * @param  AgentStackRecordResolver<Collection<int, AgentStackRecord>>  $records
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many]
        private readonly AgentStackRecordResolver $records,

        // ----------[ Dependencies ]----------

        private readonly StateTypeSelection $page,

    ) {}

    /**
     * The resolver of the stacks that hold a frame of one of these state types.
     *
     * @param  list<string>  $typeKeys
     */
    public static function holdingAnyOf(array $typeKeys): self
    {
        $selection = new StateTypeSelection($typeKeys);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context, ['page' => $selection]);
    }

    /**
     * @return list<StackTarget>
     */
    protected function resolveValue(): array
    {
        return array_values($this->records->runningHoldingAnyOf($this->page->typeKeys)->resolve()->map(self::targetOf(...))->all());
    }

    private static function targetOf(AgentStackRecord $record): StackTarget
    {
        return $record->target;
    }
}
