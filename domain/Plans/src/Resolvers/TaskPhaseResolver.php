<?php

declare(strict_types=1);

namespace Domain\Plans\Resolvers;

use App\Records\Dtos\Support\IdSelection;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use Domain\Plans\Models\Phase;
use PhpOption\Option;

/**
 * The phase that holds this task, with its plan; none when no phase holds it.
 *
 * @extends AbstractResolver<Option<Phase>>
 */
final class TaskPhaseResolver extends AbstractResolver
{
    /**
     * @param  PhaseResolver<Option<Phase>>  $phase
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Scoped(PhaseResolver::HOLDING_TASK, 'id'), Scoped(PhaseResolver::WITH_PLAN)]
        private readonly PhaseResolver $phase,

    ) {}

    /**
     * The resolver of the phase that holds this task.
     */
    public static function holding(string $taskId): self
    {
        $selection = new IdSelection($taskId);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context);
    }

    /**
     * @return Option<Phase>
     */
    protected function resolveValue(): Option
    {
        return $this->phase->resolve();
    }
}
