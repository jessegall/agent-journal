<?php

declare(strict_types=1);

namespace App\Projects\Values;

/**
 * The account an import reads through and what it was approved for: the issuer, the provider account and the exact
 * instance. Two bindings are one when every part is the same.
 */
final readonly class RepositoryBinding
{
    public function __construct(
        public string $accountId,
        public string $issuer,
        public string $subjectId,
        public string $instance,
    ) {}

    public function isSameAs(self $other): bool
    {
        return $this == $other;
    }
}
