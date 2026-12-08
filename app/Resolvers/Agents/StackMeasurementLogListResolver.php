<?php

declare(strict_types=1);

namespace App\Resolvers\Agents;

use App\Agents\Models\StackMeasurementLog;
use App\Records\Dtos\Support\RecordIdSelection;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Many;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use Illuminate\Support\Collection;

/**
 * The measurement logs of these stacks, with their frame times.
 *
 * @extends AbstractResolver<Collection<int, StackMeasurementLog>>
 */
final class StackMeasurementLogListResolver extends AbstractResolver
{
    /**
     * @param  StackMeasurementLogResolver<Collection<int, StackMeasurementLog>>  $logs
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many, Load('frameTimes'), Scoped(StackMeasurementLogResolver::OF_STACKS, 'ids')]
        private readonly StackMeasurementLogResolver $logs,

    ) {}

    /**
     * The resolver of these stacks' logs.
     *
     * @param  list<string>  $ids
     */
    public static function ofStacks(array $ids): self
    {
        $selection = new RecordIdSelection($ids);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context);
    }

    /**
     * @return Collection<int, StackMeasurementLog>
     */
    protected function resolveValue(): Collection
    {
        return $this->logs->resolve();
    }
}
