<?php

declare(strict_types=1);

namespace App\Resolvers\Agents;

use App\Agents\Dtos\Support\StackTargetSelection;
use App\Agents\Models\AgentStackRecord;
use App\Resolvers\Agents\Scopes\AuthorizedStackScope;
use App\States\Data\StackTarget;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;

/**
 * The stack the target is authorized for, locked for a change, that a state may be pushed onto: refused when it is
 * missing or closed.
 *
 * @extends AbstractResolver<AgentStackRecord>
 */
final class PushableStackResolver extends AbstractResolver
{
    /**
     * @param  AgentStackRecordResolver<AgentStackRecord>  $record
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock, Scoped(new AuthorizedStackScope())]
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

    protected function resolveValue(): AgentStackRecord
    {
        $record = $this->record->resolve();

        $record->assertOpen($record->target);

        return $record;
    }
}
