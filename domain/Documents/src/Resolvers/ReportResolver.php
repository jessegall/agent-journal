<?php

declare(strict_types=1);

namespace Domain\Documents\Resolvers;

use App\Models\Support\JournalBuilder;
use App\Support\IdList;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\ScopedRecordSelection;
use Domain\Documents\Enums\AttentionStatus;
use Domain\Documents\Models\Report;
use Domain\Documents\Resolvers\Concerns\ReportResolverIdeSupport;
use Domain\Documents\Resolvers\Scopes\ReportResolverScopes;

/**
 * The Report records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, Report>
 */
class ReportResolver extends ModelResolver
{
    use ReportResolverIdeSupport;
    use ReportResolverScopes;

    /**
     * The report body's stored length in bytes, without loading the body.
     *
     * @return ReportResolver<int>
     */
    public static function bodyBytesFor(string $id): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readBodyBytesFor($query, $id));
    }

    /**
     * @param  JournalBuilder<Report>  $query
     */
    private static function readBodyBytesFor(JournalBuilder $query, string $id): int
    {
        return (int) $query->whereKey($id)->withBodyBytes()->value('body_bytes');
    }

    /**
     * Whether the report with this id is shared and published.
     *
     * @return ReportResolver<bool>
     */
    public static function isSharedPublished(string $id): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readIsSharedPublished($query, $id));
    }

    /**
     * @param  JournalBuilder<Report>  $query
     */
    private static function readIsSharedPublished(JournalBuilder $query, string $id): bool
    {
        return $query->sharedPublished()->whereKey($id)->exists();
    }

    /**
     * The report's body.
     *
     * @return ReportResolver<string>
     */
    public static function bodyFor(string $id): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readBodyFor($query, $id));
    }

    /**
     * @param  JournalBuilder<Report>  $query
     */
    private static function readBodyFor(JournalBuilder $query, string $id): string
    {
        return (string) $query->whereKey($id)->value('body');
    }

    /**
     * How many published reports are open.
     *
     * @return ReportResolver<int>
     */
    public static function countOpen(): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readCountOpen($query));
    }

    /**
     * @param  JournalBuilder<Report>  $query
     */
    private static function readCountOpen(JournalBuilder $query): int
    {
        return $query->sharedPublished()->inAttention(AttentionStatus::Active)->count();
    }

    /**
     * The reports published and shared with the caller.
     */
    public function sharedPublished(): static
    {
        return $this->within(self::scopeSharedPublished());
    }

    /**
     * The shared and published reports among these, with only the columns their cards show.
     *
     * @param  string|list<string>  ...$ids
     * @param  list<string>  $columns
     * @return ScopedRecordSelection<Report>
     */
    public static function sharedPublishedAmongWithColumns(array $columns, array|string ...$ids): ScopedRecordSelection
    {
        $flatIds = IdList::flatten($ids);

        return self::withScope(static fn (JournalBuilder $query) => $query
            ->sharedPublished()
            ->whereKey($flatIds)
            ->select($columns));
    }

    /**
     * The report with this id when it is shared and published.
     *
     * @return ScopedRecordSelection<Report>
     */
    public static function sharedPublishedWithId(string $id): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->sharedPublished()->whereKey($id));
    }
}
