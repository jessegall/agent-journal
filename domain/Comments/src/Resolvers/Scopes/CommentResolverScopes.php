<?php

declare(strict_types=1);

namespace Domain\Comments\Resolvers\Scopes;

use App\Actors\ActorReference;
use App\Models\Support\JournalBuilder;
use App\Support\Data\RecordIdentity;
use App\Support\IdListPage;
use App\Support\Resolver\Scopes\ClosureScope;
use Carbon\CarbonImmutable;
use PhpOption\Option;

/**
 * The narrowings of CommentResolver: its model's relations, its time and the scopes it marks, written by php tools/refactor resolver-scopes.
 *
 * @code-commandments-generated
 */
trait CommentResolverScopes
{
    public function onTargetIdPage(RecordIdentity $target, IdListPage $page): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, RecordIdentity $target, IdListPage $page) => $query->scopes(['onTargetIdPage' => [
            $target,
            $page,
        ]]), $target, $page));
    }

    /**
     * @param  Option<CommentCursor>  $cursor
     */
    public function publicExcerpts(RecordIdentity $parent, Option $cursor, int $characters, int $count): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, RecordIdentity $parent, Option $cursor, int $characters, int $count) => $query->scopes(['publicExcerpts' => [
            $parent,
            $cursor,
            $characters,
            $count,
        ]]), $parent, $cursor, $characters, $count));
    }

    public function submittedAs(ActorReference $author, string $key): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, ActorReference $author, string $key) => $query->scopes(['submittedAs' => [
            $author,
            $key,
        ]]), $author, $key));
    }

    public function createdBefore(CarbonImmutable $moment): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->scopes(['createdBefore' => [$moment]]), $moment));
    }

    public function createdAfter(CarbonImmutable $moment): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->scopes(['createdAfter' => [$moment]]), $moment));
    }

    public function oldestFirst(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->scopes(['oldestFirst' => []])));
    }

    public function newestFirst(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->scopes(['newestFirst' => []])));
    }

    public function updatedSince(CarbonImmutable $moment): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->scopes(['updatedSince' => [$moment]]), $moment));
    }
}
