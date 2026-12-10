<?php

declare(strict_types=1);

namespace App\Resolvers\Access\Scopes;

use App\Models\Support\JournalBuilder;
use App\Support\Resolver\Scopes\ClosureScope;

/**
 * The narrowings of UserResolver: its model's relations, its time and the scopes it marks, written by php tools/refactor resolver-scopes.
 *
 * @code-commandments-generated
 */
trait UserResolverScopes
{
    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function withEmail(string $email): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $email) => $query->scopes(['withEmail' => [$email]]), $email));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function inIdOrder(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->scopes(['inIdOrder' => []])));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function firstMade(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->scopes(['firstMade' => []])));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function setupOwner(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->scopes(['setupOwner' => []])));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function ofDefaultInbox(string $defaultInboxId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $defaultInboxId) => $query->whereRelatedKey('defaultInbox', $defaultInboxId), $defaultInboxId));
    }
}
