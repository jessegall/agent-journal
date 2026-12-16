<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Requests;

/**
 * Git's request for a login as an agent's credential support method passes it on: Git's key=value lines.
 */
final class GitCredentialRequest extends CredentialHelperRequest
{
    /**
     * Whether Git requests the login of the host over HTTPS.
     */
    public function isForHttpsHost(string $host): bool
    {
        $lines = [
            'protocol' => '',
            'host' => '',
            ...$this->linesOfGit(),
        ];

        return $lines['protocol'] === 'https' && $lines['host'] === $host;
    }
}
