<?php

declare(strict_types=1);

namespace Domain\Sequences\Http\Pages\Sequences\Resolvers;

use Spatie\LaravelData\Optional;
use App\Http\Pages\Resolver;
use Domain\Sequences\Http\Requests\NewSequenceRequest;
use Domain\Sequences\Http\View\SequenceDetail;

/**
 * The sequence the Sequences page shows beside the list; none while an editor is open or none is named.
 *
 * @extends Resolver<SequenceDetail|Optional>
 */
final class SequenceDetailResolver extends Resolver
{
    public function __construct(
        private readonly NamedSequenceResolver $named,
        private readonly NewSequenceRequest $request,
    ) {}

    public function resolve(): SequenceDetail|Optional
    {
        $sequence = $this->named->resolve();

        if ($sequence === null || $this->request->isEditing()) {
            return Optional::create();
        }

        return SequenceDetail::fromSequence($sequence);
    }
}
