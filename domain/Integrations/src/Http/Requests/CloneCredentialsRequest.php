<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Requests;

/**
 * Git's request for a login, as the clone's credential script passes it on: the clone's token and Git's key=value lines.
 */
final class CloneCredentialsRequest extends CredentialHelperRequest
{
    /**
     * The digest of the token the credential script sent.
     */
    public function tokenDigest(): string
    {
        return hash('sha256', (string) $this->bearerToken());
    }

    /**
     * Whether Git requests the login of that repository on GitHub.
     */
    public function isFor(string $repository): bool
    {
        $lines = $this->linesOfGit();

        return isset($lines['host'], $lines['path']) && $lines['host'] === 'github.com' && $lines['path'] === "{$repository}.git";
    }
}
