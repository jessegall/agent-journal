<?php

declare(strict_types=1);

namespace Domain\Sequences\Http\Pages\Sequences\Resolvers;

use App\Deprecated\Http\Pages\PageDataResolver;
use Domain\Sequences\Http\Requests\NewSequenceRequest;
use Domain\Sequences\Http\View\SequenceDetail;
use Domain\Sequences\Models\Sequence;
use Illuminate\Container\Attributes\Scoped;
use Spatie\LaravelData\Optional;

/**
 * The sequence the Sequences page shows beside the list; none while an editor is open or none is named.
 *
 * @extends PageDataResolver<SequenceDetail|Optional>
 */
#[Scoped]
final class SequenceDetailDataResolver extends PageDataResolver
{
    public function __construct(
        private readonly NamedSequenceDataResolver $named,
        private readonly NewSequenceRequest $request,
    ) {}

    protected function resolveValue(): SequenceDetail|Optional
    {
        $sequence = $this->named->resolve();

        if (! $this->canShowSequence($sequence)) {
            return Optional::create();
        }

        return SequenceDetail::fromSequence($sequence);
    }

    /**
     * @phpstan-assert-if-true =Sequence $sequence
     */
    private function canShowSequence(Sequence|null $sequence = null): bool
    {
        return $sequence !== null && ! $this->request->isEditing();
    }
}
