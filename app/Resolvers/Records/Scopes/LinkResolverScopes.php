<?php

declare(strict_types=1);

namespace App\Resolvers\Records\Scopes;

use App\Models\Support\JournalBuilder;
use App\Support\Data\RecordIdentity;
use App\Support\Resolver\Scopes\ClosureScope;
use Illuminate\Database\Eloquent\Model;

/**
 * The narrowings of LinkResolver: its model's relations, its time and the scopes it marks, written by php tools/refactor resolver-scopes.
 *
 * @code-commandments-generated
 */
trait LinkResolverScopes
{
    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function shownFor(Model $record): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, Model $record) => $query->scopes(['shownFor' => [$record]]), $record));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function fromRecordToType(Model $record, string $type): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, Model $record, string $type) => $query->scopes(['fromRecordToType' => [$record, $type]]), $record, $type));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function between(Model $first, Model $second): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, Model $first, Model $second) => $query->scopes(['between' => [$first, $second]]), $first, $second));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function betweenKeys(RecordIdentity $first, RecordIdentity $second): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, RecordIdentity $first, RecordIdentity $second) => $query->scopes(['betweenKeys' => [$first, $second]]), $first, $second));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function betweenRecords(array $records): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, array $records) => $query->scopes(['betweenRecords' => [$records]]), $records));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function touchingRecords(array $records): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, array $records) => $query->scopes(['touchingRecords' => [$records]]), $records));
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

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function acrossProjects(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->scopes(['acrossProjects' => []])));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function ofProject(string $projectId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $projectId) => $query->whereRelatedKey('project', $projectId), $projectId));
    }
}
