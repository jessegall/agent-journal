<?php

declare(strict_types=1);

namespace Domain\Problems\Resolvers\Scopes;

use App\Actors\ActorReference;
use App\Models\Support\JournalBuilder;
use App\Support\Data\RecordIdentity;
use App\Support\Resolver\Scopes\ClosureScope;
use Carbon\CarbonImmutable;
use Domain\Problems\Data\ProblemSubject;
use Domain\Problems\Enums\ProblemSeverity;

/**
 * The narrowings of ProblemResolver: its model's relations, its time and the scopes it marks, written by php tools/refactor resolver-scopes.
 *
 * @code-commandments-generated
 */
trait ProblemResolverScopes
{
    /**
     * @param  list<string>  $keys
     */
    public function ofActiveKeys(array $keys): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, array $keys) => $query->scopes(['ofActiveKeys' => [$keys]]), $keys));
    }

    public function oldestFirst(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->scopes(['oldestFirst' => []])));
    }

    public function activeFor(ProblemSubject $subject): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, ProblemSubject $subject) => $query->scopes(['activeFor' => [$subject]]), $subject));
    }

    public function active(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->scopes(['active' => []])));
    }

    public function closedAsCleared(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->scopes(['closedAsCleared' => []])));
    }

    public function closedAsFixed(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->scopes(['closedAsFixed' => []])));
    }

    public function ignoredBy(ActorReference $owner): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, ActorReference $owner) => $query->scopes(['ignoredBy' => [$owner]]), $owner));
    }

    public function open(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->scopes(['open' => []])));
    }

    public function shownTo(ActorReference $owner): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, ActorReference $owner) => $query->scopes(['shownTo' => [$owner]]), $owner));
    }

    public function hiddenFrom(ActorReference $owner): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, ActorReference $owner) => $query->scopes(['hiddenFrom' => [$owner]]), $owner));
    }

    public function withIgnoresBy(ActorReference $owner): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, ActorReference $owner) => $query->scopes(['withIgnoresBy' => [$owner]]), $owner));
    }

    public function ofSeverity(ProblemSeverity $severity): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, ProblemSeverity $severity) => $query->scopes(['ofSeverity' => [$severity]]), $severity));
    }

    public function closedSince(CarbonImmutable $time, bool $isBefore): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $time, bool $isBefore) => $query->scopes(['closedSince' => [$time, $isBefore]]), $time, $isBefore));
    }

    public function handedTo(ActorReference $recipient): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, ActorReference $recipient) => $query->scopes(['handedTo' => [$recipient]]), $recipient));
    }

    public function withMessage(RecordIdentity $message): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, RecordIdentity $message) => $query->scopes(['withMessage' => [$message]]), $message));
    }

    public function selectHandoffMessage(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->scopes(['selectHandoffMessage' => []])));
    }

    public function newestFirst(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->scopes(['newestFirst' => []])));
    }

    public function latestClosedFirst(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->scopes(['latestClosedFirst' => []])));
    }

    public function createdBefore(CarbonImmutable $moment): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->scopes(['createdBefore' => [$moment]]), $moment));
    }

    public function createdAfter(CarbonImmutable $moment): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->scopes(['createdAfter' => [$moment]]), $moment));
    }

    public function updatedSince(CarbonImmutable $moment): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->scopes(['updatedSince' => [$moment]]), $moment));
    }
}
