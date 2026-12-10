<?php

declare(strict_types=1);

namespace Domain\Integrations\Dtos\Support;

/**
 * The import a clone relay asks for, by the digest of the credential it was given.
 *
 * @deprecated
 */
final readonly class CredentialDigestSelection
{
    public function __construct(public string $credentialDigest) {}
}
