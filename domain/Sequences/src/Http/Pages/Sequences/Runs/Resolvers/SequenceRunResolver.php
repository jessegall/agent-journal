<?php

declare(strict_types=1);

namespace Domain\Sequences\Http\Pages\Sequences\Runs\Resolvers;

use App\Http\Pages\Resolver;
use Domain\Sequences\Exceptions\SequenceRunMissing;
use Domain\Sequences\Http\Requests\SequenceRunsRequest;
use Domain\Sequences\Models\SequenceRun;
use Domain\Sequences\Repositories\Support\SequenceRunReader;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The run the Runs page's address asks for, read once for the request; none on the list alone, and one the caller may
 * not read is not found.
 *
 * @extends Resolver<SequenceRun|null>
 */
final class SequenceRunResolver extends Resolver
{
    private SequenceRun|null $run = null;

    public function __construct(
        private readonly SequenceRunReader $runs,
        private readonly SequenceRunsRequest $request,
    ) {}

    public function resolve(): SequenceRun|null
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
