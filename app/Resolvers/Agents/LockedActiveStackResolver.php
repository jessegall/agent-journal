<?php

declare(strict_types=1);

namespace App\Resolvers\Agents;

use App\Agents\Dtos\Support\StackTargetSelection;
use App\Agents\Models\AgentStackRecord;
use App\States\Data\StackTarget;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use PhpOption\Option;

/**
 * The active stack the target is authorized for, locked for a change; none when it is missing or closed.
 *
 * @extends AbstractResolver<Option<AgentStackRecord>>
 */
final class LockedActiveStackResolver extends AbstractResolver
{
    /**
     * @param  AgentStackRecordResolver<Option<AgentStackRecord>>  $record
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Lock, Scoped(AgentStackRecordResolver::AUTHORIZED_FOR)]
        private readonly AgentStackRecordResolver $record,

    ) {}

    /**
     * The resolver of the stack the target is authorized for, locked.
     */
    public static function forTarget(StackTarget $target): self
    {
        $selection = new StackTargetSelection($target);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context);
    }

    /**
     * @return Option<AgentStackRecord>
     */
    protected function resolveValue(): Option
    {
        return $this->record->resolve()->filter(fn (AgentStackRecord $record) => $record->isActive());
    }
}
