<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Requests;

/**
 * Git's request for a login as an agent's credential helper passes it on: Git's key=value lines.
 */
final class GitCredentialRequest extends CredentialHelperRequest
{
    /**
     * Whether Git asks for the login of the host over HTTPS.
     */
    public function isForHttpsHost(string $host): bool
    {
        $lines = $this->linesOfGit();

        return ($lines['protocol'] ?? '') === 'https' && ($lines['host'] ?? '') === $host;
    }
}
