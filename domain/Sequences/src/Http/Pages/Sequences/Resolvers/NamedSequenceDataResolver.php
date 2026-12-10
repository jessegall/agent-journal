<?php

declare(strict_types=1);

namespace Domain\Sequences\Http\Pages\Sequences\Resolvers;

use App\Deprecated\Http\Pages\PageDataResolver;
use Domain\Sequences\Exceptions\SequenceMissing;
use Domain\Sequences\Http\Requests\NewSequenceRequest;
use Domain\Sequences\Models\Sequence;
use Domain\Sequences\Resolvers\SequenceResolver;
use Illuminate\Container\Attributes\Scoped;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The sequence the Sequences page's address names, read once for the request; none on the list or a new sequence's
 * editor, and one that is not there is not found.
 *
 * @extends PageDataResolver<Sequence|null>
 */
#[Scoped]
final class NamedSequenceDataResolver extends PageDataResolver
{
    private Sequence|null $sequence = null;

    public function __construct(private readonly NewSequenceRequest $request) {}

    protected function resolveValue(): Sequence|null
    {
        $id = $this->request->sequenceId();

        if ($id === null) {
            return null;
        }

        try {
            return $this->sequence ??= SequenceResolver::one($id)->resolve();
        } catch (SequenceMissing $missing) {
            throw new NotFoundHttpException(previous: $missing);
        }
    }
}
