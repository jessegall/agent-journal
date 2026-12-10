<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Resolvers;

use App\Support\Data\RecordIdentity;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use Domain\Plans\Models\Phase;
use Domain\Plans\Resolvers\PhaseResolver;
use PhpOption\Option;

/**
 * The phase that holds a task, with its plan; none when no phase holds it.
 *
 * @extends AbstractResolver<Option<Phase>>
 */
final class HoldingPhaseResolver extends AbstractResolver
{
    /**
     * @param  PhaseResolver<Option<Phase>>  $phase
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Load('plan')]
        private readonly PhaseResolver $phase,

        // ----------[ Dependencies ]----------

        private readonly RecordIdentity $page,

    ) {}

    /**
     * The resolver of the phase that holds the task.
     */
    public static function ofTask(RecordIdentity $task): self
    {
        $context = ResolverContext::of(['page' => $task]);

        return ResolverFactory::build(self::class, $context, ['page' => $task]);
    }

    /**
     * @return Option<Phase>
     */
    protected function resolveValue(): Option
    {
        return $this->phase->holdingTask($this->page->id)->resolve();
    }
}
