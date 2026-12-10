<?php

declare(strict_types=1);

namespace App\Resolvers\Shell\Scopes;

use App\Models\Support\JournalBuilder;
use App\Shell\ReceiptCaller;
use App\Support\Resolver\Scopes\ClosureScope;
use Carbon\CarbonImmutable;

/**
 * The narrowings of ShellReceiptResolver: its model's relations, its time and the scopes it marks, written by php tools/refactor resolver-scopes.
 *
 * @code-commandments-generated
 */
trait ShellReceiptResolverScopes
{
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
    public function dueForExpiry(int $limit): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, int $limit) => $query->scopes(['dueForExpiry' => [$limit]]), $limit));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function ofRequest(string $command, string $requestKey): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $command, string $requestKey) => $query->scopes(['ofRequest' => [$command, $requestKey]]), $command, $requestKey));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function ofCaller(ReceiptCaller $caller): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, ReceiptCaller $caller) => $query->scopes(['ofCaller' => [$caller]]), $caller));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function withRequestKey(string $requestKey): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $requestKey) => $query->scopes(['withRequestKey' => [$requestKey]]), $requestKey));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function withContractMajor(int $major): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, int $major) => $query->scopes(['withContractMajor' => [$major]]), $major));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function newestCreatedFirst(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->scopes(['newestCreatedFirst' => []])));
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
    public function newestFirst(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->scopes(['newestFirst' => []])));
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
