<?php

declare(strict_types=1);

namespace Domain\Sequences\Http\Pages\Sequences\Runs\Resolvers;

use App\Http\Pages\PageDataResolver;
use Domain\Sequences\Exceptions\SequenceRunMissing;
use Domain\Sequences\Http\Requests\SequenceRunsRequest;
use Domain\Sequences\Models\SequenceRun;
use Domain\Sequences\Repositories\Support\SequenceRunReader;
use Illuminate\Container\Attributes\Scoped;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The run the Runs page's address asks for, read once for the request; none on the list alone, and one the caller may
 * not read is not found.
 *
 * @extends PageDataResolver<SequenceRun|null>
 */
#[Scoped]
final class SequenceRunResolver extends PageDataResolver
{
    private SequenceRun|null $run = null;

    public function __construct(
        private readonly SequenceRunReader $runs,
        private readonly SequenceRunsRequest $request,
    ) {}

    protected function resolveValue(): SequenceRun|null
    {
        $number = $this->request->runNumber();

        if ($number === null) {
            return null;
        }

        try {
            return $this->run ??= $this->runs->numbered($number);
        } catch (SequenceRunMissing $missing) {
            throw new NotFoundHttpException(previous: $missing);
        }
    }
}
