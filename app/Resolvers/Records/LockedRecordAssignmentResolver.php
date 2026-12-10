<?php

declare(strict_types=1);

namespace App\Resolvers\Records;

use App\Records\Models\AssignmentRecord;
use App\Resolvers\Dtos\Support\IdentitySelection;
use App\Support\Data\RecordIdentity;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use PhpOption\Option;

/**
 * The record's assignment, locked for a change; none while the record is not assigned.
 *
 * @extends AbstractResolver<Option<AssignmentRecord>>
 *
 * @deprecated
 */
final class LockedRecordAssignmentResolver extends AbstractResolver
{
    /**
     * @param  AssignmentRecordResolver<Option<AssignmentRecord>>  $record
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Lock]
        private readonly AssignmentRecordResolver $record,

        // ----------[ Dependencies ]----------

        private readonly IdentitySelection $page,

    ) {}

    /**
     * The resolver of the record's assignment.
     */
    public static function of(RecordIdentity $record): self
    {
        $selection = new IdentitySelection($record);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context, ['page' => $selection]);
    }

    /**
     * @return Option<AssignmentRecord>
     */
    protected function resolveValue(): Option
    {
        return $this->record->forRecord($this->page->record)->resolve();
    }
}
