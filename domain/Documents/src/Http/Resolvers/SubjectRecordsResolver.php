<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Resolvers;

use App\Http\Pages\Resolver;
use App\Records\Contracts\RecordRepository;
use App\Support\Data\RecordIdentity;
use Domain\Documents\Http\Requests\CreateRecordRequest;
use Illuminate\Container\Attributes\Scoped;

/**
 * The records a new document or report is about, from the names the request gives, such as task 12.
 *
 * @extends Resolver<list<RecordIdentity>>
 */
#[Scoped]
final class SubjectRecordsResolver extends Resolver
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
