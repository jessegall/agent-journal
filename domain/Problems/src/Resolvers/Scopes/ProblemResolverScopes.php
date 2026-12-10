<?php

declare(strict_types=1);

namespace Domain\Problems\Resolvers\Scopes;

use App\Actors\ActorReference;
use App\Models\Support\JournalBuilder;
use App\Support\Data\RecordIdentity;
use App\Support\Resolver\Scopes\ClosureScope;
use Carbon\CarbonImmutable;
use Domain\Problems\Data\ProblemSubject;

/**
 * The narrowings of ProblemResolver: its model's relations, its time and the scopes it marks, written by php tools/refactor resolver-scopes.
 *
 * @code-commandments-generated
 */
trait ProblemResolverScopes
{
    /**
     * @param  list<string>  $keys
     * @return $this
     *
     * @phpstan-return static
     */
    public function ofActiveKeys(array $keys): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, array $keys) => $query->scopes(['ofActiveKeys' => [$keys]]), $keys));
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
    public function activeFor(ProblemSubject $subject): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, ProblemSubject $subject) => $query->scopes(['activeFor' => [$subject]]), $subject));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function active(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->scopes(['active' => []])));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function closedAsCleared(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->scopes(['closedAsCleared' => []])));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function closedAsFixed(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->scopes(['closedAsFixed' => []])));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function ignoredBy(ActorReference $owner): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, ActorReference $owner) => $query->scopes(['ignoredBy' => [$owner]]), $owner));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function withIgnoresBy(ActorReference $owner): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, ActorReference $owner) => $query->scopes(['withIgnoresBy' => [$owner]]), $owner));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function handedTo(ActorReference $recipient): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, ActorReference $recipient) => $query->scopes(['handedTo' => [$recipient]]), $recipient));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function withMessage(RecordIdentity $message): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, RecordIdentity $message) => $query->scopes(['withMessage' => [$message]]), $message));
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
    public function createdBefore(CarbonImmutable $moment): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->scopes(['createdBefore' => [$moment]]), $moment));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function createdAfter(CarbonImmutable $moment): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->scopes(['createdAfter' => [$moment]]), $moment));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function updatedSince(CarbonImmutable $moment): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->scopes(['updatedSince' => [$moment]]), $moment));
    }
}
