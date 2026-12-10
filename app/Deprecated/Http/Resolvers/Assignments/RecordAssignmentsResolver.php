<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Resolvers\Assignments;

use App\Deprecated\Assignments\Dtos\Support\RecordAssignmentSelection;
use App\Deprecated\Records\Models\AssignmentRecord;
use App\Deprecated\Resolvers\Records\AssignmentRecordResolver;
use App\Deprecated\Support\Resolver\AbstractResolver;
use App\Deprecated\Support\Resolver\Attributes\Many;
use App\Deprecated\Support\Resolver\ResolverContext;
use App\Deprecated\Support\Resolver\ResolverFactory;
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
