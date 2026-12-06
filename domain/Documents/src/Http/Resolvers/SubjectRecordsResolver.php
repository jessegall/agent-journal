<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Resolvers;

use App\Records\Contracts\RecordRepository;
use App\Support\Data\RecordIdentity;
use App\Support\Resolver\AbstractResolver;
use Domain\Documents\Http\Requests\CreateRecordRequest;
use Illuminate\Container\Attributes\Scoped;

/**
 * The records a new document or report is about, from the names the request gives, such as task 12.
 *
 * @extends AbstractResolver<list<RecordIdentity>>
 */
#[Scoped]
final class SubjectRecordsResolver extends AbstractResolver
{
    public function __construct(
        private readonly CreateRecordRequest $request,
        private readonly RecordRepository $records,
    ) {}

    /**
     * @return list<RecordIdentity>
     */
    protected function resolveValue(): array
    {
        return array_map($this->records->identify(...), $this->request->subjectReferences());
    }
}
