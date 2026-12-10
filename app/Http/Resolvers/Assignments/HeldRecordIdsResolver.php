<?php

declare(strict_types=1);

namespace App\Http\Resolvers\Assignments;

use App\Assignments\Dtos\Support\HeldRecordSelection;
use App\Records\Models\AssignmentRecord;
use App\Resolvers\Records\AssignmentRecordResolver;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Many;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use Illuminate\Support\Collection;

/**
 * The ids of the records of one type an assignee holds or shares, one page of them by record id.
 *
 * @extends AbstractResolver<list<string>>
 */
final class HeldRecordIdsResolver extends AbstractResolver
{
    /**
     * @param  AssignmentRecordResolver<Collection<int, AssignmentRecord>>  $records
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many]
        private readonly AssignmentRecordResolver $records,

        // ----------[ Dependencies ]----------

        private readonly HeldRecordSelection $page,

    ) {}

    /**
     * The resolver of the record ids the selection names.
     */
    public static function of(HeldRecordSelection $selection): self
    {
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context, ['page' => $selection]);
    }

    /**
     * @return list<string>
     */
    protected function resolveValue(): array
    {
        $assignments = $this->records->heldOrSharedOnPage($this->page->holder, $this->page->shared, $this->page->recordType, $this->page->page)->resolve();

        return array_values($assignments->map(static fn (AssignmentRecord $assignment) => (string) $assignment->record_id)->all());
    }
}
