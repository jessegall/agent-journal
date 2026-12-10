<?php

declare(strict_types=1);

namespace App\Deprecated\Access\Data;

use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;

/**
 * What ensuring the installation's owner did: the owner's id, whether the account was made, and whether its password
 * was set.
 *
 * @deprecated
 */
final class InstallationOwnerResult extends Data
{
    public function __construct(
        #[Ulid]
        public readonly string $userId,
        public readonly bool $wasCreated,
        public readonly bool $hasChangedPassword,
    ) {}
}
