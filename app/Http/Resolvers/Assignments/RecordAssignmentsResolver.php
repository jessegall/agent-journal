<?php

declare(strict_types=1);

namespace App\Http\Resolvers\Assignments;

use App\Assignments\Dtos\Support\RecordAssignmentSelection;
use App\Records\Models\AssignmentRecord;
use App\Resolvers\Records\AssignmentRecordResolver;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Many;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use Illuminate\Support\Collection;

/**
 * The assignments of any of these records, oldest first, at most this many.
 *
 * @extends AbstractResolver<Collection<int, AssignmentRecord>>
 */
final class RecordAssignmentsResolver extends AbstractResolver
{
    /**
     * @param  AssignmentRecordResolver<Collection<int, AssignmentRecord>>  $records
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many]
        private readonly AssignmentRecordResolver $records,

        // ----------[ Dependencies ]----------

        private readonly RecordAssignmentSelection $page,

    ) {}

    /**
     * The resolver of the oldest assignments of the records, at most the limit.
     *
     * @param  array<string, list<string>>  $idsByType
     */
    public static function oldest(array $idsByType, int $limit): self
    {
        $selection = new RecordAssignmentSelection($idsByType, $limit);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context, ['page' => $selection]);
    }

    /**
     * @return Collection<int, AssignmentRecord>
     */
    protected function resolveValue(): Collection
    {
        return $this->records->ofAnyRecordsOldest($this->page->idsByType, $this->page->limit)->resolve();
    }
}
