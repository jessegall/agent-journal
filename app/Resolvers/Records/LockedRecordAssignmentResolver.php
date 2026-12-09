<?php

declare(strict_types=1);

namespace App\Resolvers\Records;

use App\Resolvers\Dtos\Support\IdentitySelection;
use App\Records\Models\AssignmentRecord;
use App\Support\Data\RecordIdentity;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use PhpOption\Option;

/**
 * The record's assignment, locked for a change; none while the record is not assigned.
 *
 * @extends AbstractResolver<Option<AssignmentRecord>>
 */
final class LockedRecordAssignmentResolver extends AbstractResolver
{
    /**
     * @param  AssignmentRecordResolver<Option<AssignmentRecord>>  $record
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Lock, Scoped(AssignmentRecordResolver::FOR_RECORD)]
        private readonly AssignmentRecordResolver $record,

    ) {}

    /**
     * The resolver of the record's assignment.
     */
    public static function of(RecordIdentity $record): self
    {
        $selection = new IdentitySelection($record);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context);
    }

    /**
     * @return Option<AssignmentRecord>
     */
    protected function resolveValue(): Option
    {
        return $this->record->resolve();
    }
}
