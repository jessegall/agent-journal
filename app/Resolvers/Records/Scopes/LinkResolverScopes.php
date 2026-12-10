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
    public function shownFor(Model $record): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, Model $record) => $query->shownFor($record), $record));
    }

    public function fromRecordToType(Model $record, string $type): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, Model $record, string $type) => $query->fromRecordToType($record, $type), $record, $type));
    }

    public function between(Model $first, Model $second): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, Model $first, Model $second) => $query->between($first, $second), $first, $second));
    }

    public function betweenKeys(RecordIdentity $first, RecordIdentity $second): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, RecordIdentity $first, RecordIdentity $second) => $query->betweenKeys($first, $second), $first, $second));
    }

    public function betweenRecords(array $records): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, array $records) => $query->betweenRecords($records), $records));
    }

    public function touchingRecords(array $records): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, array $records) => $query->touchingRecords($records), $records));
    }

    public function oldestFirst(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->oldestFirst()));
    }

    public function newestFirst(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->newestFirst()));
    }

    public function acrossProjects(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->acrossProjects()));
    }

    public function ofProject(string $projectId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $projectId) => $query->whereRelatedKey('project', $projectId), $projectId));
    }
}
