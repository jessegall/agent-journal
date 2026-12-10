<?php

declare(strict_types=1);

namespace App\Resolvers\Records\Scopes;

use App\Models\Support\JournalBuilder;
use App\Support\Assign\AssigneeIdentity;
use App\Support\Data\RecordIdentity;
use App\Support\IdListPage;
use App\Support\Resolver\Scopes\ClosureScope;

/**
 * The narrowings of AssignmentRecordResolver: its model's relations, its time and the scopes it marks, written by php tools/refactor resolver-scopes.
 *
 * @code-commandments-generated
 */
trait AssignmentRecordResolverScopes
{
    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function forRecord(RecordIdentity $record): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, RecordIdentity $record) => $query->scopes(['forRecord' => [$record]]), $record));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function heldForRetirement(AssigneeIdentity $holder): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, AssigneeIdentity $holder) => $query->scopes(['heldForRetirement' => [$holder]]), $holder));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function heldOrSharedOnPage(AssigneeIdentity $holder, array $shared, string $recordType, IdListPage $page): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, AssigneeIdentity $holder, array $shared, string $recordType, IdListPage $page) => $query->scopes(['heldOrSharedOnPage' => [$holder, $shared, $recordType, $page]]), $holder, $shared, $recordType, $page));
    }

    /**
     * @param  array<string, list<string>>  $idsByType
     * @return $this
     *
     * @phpstan-return static
     */
    public function ofAnyRecordsOldest(array $idsByType, int $limit): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, array $idsByType, int $limit) => $query->scopes(['ofAnyRecordsOldest' => [$idsByType, $limit]]), $idsByType, $limit));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function oldestFirst(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->scopes(['oldestFirst' => []])));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function newestFirst(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->scopes(['newestFirst' => []])));
    }
}
