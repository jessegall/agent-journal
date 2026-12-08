<?php

declare(strict_types=1);

namespace App\Resolvers\Records;

use App\Assignments\Dtos\Support\AssigneeSelection;
use App\Records\Models\AssignmentRecord;
use App\Support\Assign\AssigneeIdentity;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Many;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use Illuminate\Support\Collection;

/**
 * Every assignment the holder holds, oldest first and keyed by id, locked for its retirement.
 *
 * @extends AbstractResolver<Collection<string, AssignmentRecord>>
 */
final class RetiringHolderAssignmentResolver extends AbstractResolver
{
    /**
     * @param  AssignmentRecordResolver<Collection<int, AssignmentRecord>>  $records
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many, Lock]
        #[Scoped(AssignmentRecordResolver::OLDEST_FIRST)]
        #[Scoped(AssignmentRecordResolver::HELD_FOR_RETIREMENT, 'assignee')]
        private readonly AssignmentRecordResolver $records,

    ) {}

    /**
     * The resolver of the holder's assignments.
     */
    public static function of(AssigneeIdentity $holder): self
    {
        $selection = new AssigneeSelection($holder);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context);
    }

    /**
     * @return Collection<string, AssignmentRecord>
     */
    protected function resolveValue(): Collection
    {
        return $this->records->resolve()->keyBy('id');
    }
}
