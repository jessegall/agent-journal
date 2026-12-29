<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Secrets\Contracts\SecretStorage;
use App\Engine\Secrets\Exceptions\SecretUnreadable;
use Override;

/**
 * A secret store that keeps its secrets in memory, for a test that holds no real token.
 */
final class FakeSecretStorage implements SecretStorage
{
    /**
     * How many secrets were ever sealed, so no reference comes back once its secret was erased.
     */
    private int $sealed;

    /**
     * @param  array<string, array{secret: string, owner: string}>  $kept  what it holds from the start, by reference
     */
    public function __construct(private array $kept = [])
    {
        $numbers = array_map(static fn (string $reference): int => (int) substr($reference, 3), array_keys($kept));

        $this->sealed = max([0, ...$numbers]);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function seal(string $secret, string $owner): string
    {
        $this->sealed++;

        $reference = 'k2-'.str_pad((string) $this->sealed, 26, '0', STR_PAD_LEFT);

        $this->kept[$reference] = [
            'secret' => $secret,
            'owner' => $owner,
        ];

        return $reference;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function open(string $reference, string $owner): string
    {
        $entry = $this->kept[$reference] ?? null;

        if ($this->isMissingOrDifferentOwner($owner, Option::fromValue($entry))) {
            throw SecretUnreadable::refused();
        }

        return $entry['secret'];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function erase(string $reference): void
    {
        unset($this->kept[$reference]);
    }

    /**
     * Whether the reference still names a secret.
     */
    public function holds(string $reference): bool
    {
        return array_key_exists($reference, $this->kept);
    }

    /**
     * Everything it holds, by reference.
     *
     * @return array<string, array{secret: string, owner: string}>
     */
    public function kept(): array
    {
        return $this->kept;
    }

    /**
     * How many secrets are kept.
     */
    public function count(): int
    {
        return count($this->kept);
    }

    /**
     * Whether there is no entry or it belongs to another owner.
     *
     * @param  string  $owner
     * @param  Option<array{secret: string, owner: string}>  $entry
     * @return bool
     */
    private function isMissingOrDifferentOwner(string $owner, Option $entry = new None()): bool
    {
        return $entry->isEmpty() || $entry->get()['owner'] !== $owner;
    }
}
