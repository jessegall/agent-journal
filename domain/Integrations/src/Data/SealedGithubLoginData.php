<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Deprecated\Data\Attributes\Rules\ExternalId;
use Spatie\LaravelData\Data;

/**
 * A GitHub token the credential service checked and sealed: the account it belongs to and the reference that names
 * the sealed copy, never the token.
 *
 * @deprecated
 */
final class SealedGithubLoginData extends Data
{
    public function __construct(
        #[ExternalId('GitHub')]
        public readonly string $remoteId,
        public readonly string $login,
        public readonly string $reference,
    ) {}
}
