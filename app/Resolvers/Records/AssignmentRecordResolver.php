<?php

declare(strict_types=1);

namespace App\Resolvers\Records;

use App\Records\Models\AssignmentRecord;
use App\Records\Support\Eloquent\SignedInScope;
use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Resolvers\Records\Generated\AssignmentRecordResolverMakers;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\CollectionResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\OptionResolver;
use App\Support\Resolver\PaginatorResolver;
use App\Support\Resolver\RecordResolver;
use App\Support\Resolver\ScopedRecords;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The AssignmentRecord records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in AssignmentRecordResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements ResolvesRecordsContract<AssignmentRecord>
 *
 * @method static ScopedRecords<AssignmentRecord, AssignmentRecordResolver<AssignmentRecord> & RecordResolver<AssignmentRecord>, AssignmentRecordResolver<Option<AssignmentRecord>> & OptionResolver<AssignmentRecord>, AssignmentRecordResolver<Collection<int, AssignmentRecord>> & CollectionResolver<AssignmentRecord>, AssignmentRecordResolver<LengthAwarePaginator<int, AssignmentRecord>> & PaginatorResolver<AssignmentRecord>> forRecords(string $type, list<string> $ids)
 */
class AssignmentRecordResolver extends ModelResolver implements ResolvesRecordsContract
{
    /**
     * @use AssignmentRecordResolverMakers<T>
     */
    use AssignmentRecordResolverMakers;

    /**
     * The current assignments of these records of one type, read by a trusted provider path.
     *
     * @param  list<string>  $ids
     * @return ScopedRecords<AssignmentRecord, AssignmentRecordResolver<AssignmentRecord> & RecordResolver<AssignmentRecord>, AssignmentRecordResolver<Option<AssignmentRecord>> & OptionResolver<AssignmentRecord>, AssignmentRecordResolver<Collection<int, AssignmentRecord>> & CollectionResolver<AssignmentRecord>, AssignmentRecordResolver<LengthAwarePaginator<int, AssignmentRecord>> & PaginatorResolver<AssignmentRecord>>
     */
    protected static function scopeForRecords(string $type, array $ids): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->withoutGlobalScope(SignedInScope::class)
            ->ofRecordIds($type, $ids));
    }
}
