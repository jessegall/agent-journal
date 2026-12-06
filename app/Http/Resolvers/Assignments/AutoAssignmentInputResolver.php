<?php

declare(strict_types=1);

namespace App\Http\Resolvers\Assignments;

use App\Http\Pages\Resolver;
use App\Http\Requests\Assignments\ChangeAutoAssignmentRequest;
use App\Records\Contracts\RecordRepository;
use App\Support\AutoAssignmentInput;
use App\Support\Data\CandidatesReference;
use App\Support\Data\RecordIdentity;
use App\Support\RecordReference;
use Illuminate\Container\Attributes\Scoped;

/**
 * An auto assignment as the request asks for it, with every named record turned into its id; a name that reads as no
 * record is refused here.
 *
 * @extends Resolver<AutoAssignmentInput>
 */
#[Scoped]
final class AutoAssignmentInputResolver extends Resolver
{
    public function __construct(
        private readonly ChangeAutoAssignmentRequest $request,
        private readonly RecordRepository $records,
    ) {}

    protected function resolveValue(): AutoAssignmentInput
    {
        $ids = array_map($this->idOf(...), $this->request->recordReferences());
        $candidates = new CandidatesReference($this->request->candidatesKey(), $this->target(), $ids);

        return new AutoAssignmentInput($this->request->key(), $candidates, $this->request->size());
    }

    private function idOf(RecordReference $reference): string
    {
        return $this->records->identify($reference)->id;
    }

    private function target(): RecordIdentity|null
    {
        $reference = $this->request->targetReference();

        if ($reference === null) {
            return null;
        }

        return $this->records->identify($reference);
    }
}
