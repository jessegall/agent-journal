<?php

declare(strict_types=1);

namespace Domain\Integrations\Dtos;

use Domain\Integrations\Enums\CredentialSource;
use Spatie\LaravelData\Dto;

/**
 * A credential the service confirmed, already sealed: the remote identity it belongs to, where it came from and the
 * reference of its sealed file, never its bytes.
 *
 * @deprecated
 */
final class VerifiedCredential extends Dto
{
    public function __construct(
        public readonly string $remoteId,
        public readonly string $login,
        public readonly CredentialSource $source,
        public readonly string $reference,
    ) {}
}
