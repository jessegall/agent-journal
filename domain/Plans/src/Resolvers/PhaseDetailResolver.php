<?php

declare(strict_types=1);

namespace Domain\Plans\Resolvers;

use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use Domain\Plans\Dtos\PhaseDetail;
use Domain\Plans\Dtos\Support\PhaseSelection;
use Domain\Plans\Models\Phase;
use Illuminate\Container\Attributes\Scoped;

/**
 * A phase with its tasks in order, as a read shows it; a missing phase is refused as PhaseMissing.
 *
 * @extends AbstractResolver<PhaseDetail>
 */
#[Scoped]
final class PhaseDetailResolver extends AbstractResolver
{
    /**
     * @param  PhaseResolver<Phase>  $phase
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind]
        private readonly PhaseResolver $phase,

    ) {}

    /**
     * The resolver of the phase with this id.
     */
    public static function forPhase(string $phaseId): self
    {
        $selection = new PhaseSelection($phaseId);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context);
    }

    protected function resolveValue(): PhaseDetail
    {
        $phase = $this->phase->resolve();

        return $phase->details($phase->taskIds());
    }
}
