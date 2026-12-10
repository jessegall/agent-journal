<?php

declare(strict_types=1);

namespace App\Deprecated\Resolvers\Records;

use App\Deprecated\Records\Models\AssignmentRecord;
use App\Deprecated\Resolvers\Dtos\Support\AssigneeSelection;
use App\Deprecated\Support\Assign\AssigneeIdentity;
use App\Deprecated\Support\Resolver\AbstractResolver;
use App\Deprecated\Support\Resolver\Attributes\Lock;
use App\Deprecated\Support\Resolver\Attributes\Many;
use App\Deprecated\Support\Resolver\ResolverContext;
use App\Deprecated\Support\Resolver\ResolverFactory;
use Illuminate\Support\Collection;
use App\Deprecated\Resolvers\Records\AssignmentRecordResolver;

/**
 * Every assignment the holder holds, oldest first and keyed by id, locked for its retirement.
 *
 * @extends AbstractResolver<Collection<string, AssignmentRecord>>
 *
 * @deprecated
 */
final class RetiringHolderAssignmentResolver extends AbstractResolver
{
    /**
     * @param  AssignmentRecordResolver<Collection<int, AssignmentRecord>>  $records
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many, Lock]
        private readonly AssignmentRecordResolver $records,

        // ----------[ Dependencies ]----------

        private readonly AssigneeSelection $page,

    ) {}

    /**
     * The resolver of the holder's assignments.
     */
    public static function of(AssigneeIdentity $holder): self
    {
        $selection = new AssigneeSelection($holder);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context, ['page' => $selection]);
    }

    /**
     * @return Collection<string, AssignmentRecord>
     */
    protected function resolveValue(): Collection
    {
        return $this->records->oldestFirst()->heldForRetirement($this->page->assignee)->resolve()->keyBy('id');
    }
}
