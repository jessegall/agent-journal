<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Pages\Plans\Resolvers;

use App\Records\Exceptions\RecordUnavailable;
use App\Support\Resolver\AbstractResolver;
use Domain\Plans\Http\Requests\PlanRequest;
use Domain\Plans\Http\Resolvers\NumberedPhaseResolver;
use Domain\Plans\Models\Phase;
use Illuminate\Container\Attributes\Scoped;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * The phase a plan's outline asks the tasks of, by its number, or none when the outline names no phase.
 *
 * @extends AbstractResolver<Option<Phase>>
 */
#[Scoped]
final class OutlinePhaseResolver extends AbstractResolver
{
    public function __construct(private readonly PlanRequest $request) {}

    /**
     * @return Option<Phase>
     */
    protected function resolveValue(): Option
    {
        $number = $this->request->outlinePageRequest()->phase;

        if ($number === null) {
            return None::create();
        }

        $missing = RecordUnavailable::numbered('phase', $number);
        $phase = NumberedPhaseResolver::inPlan($this->request->targetId(), $number)->resolve()->getOrThrow($missing);

        return new Some($phase);
    }
}
