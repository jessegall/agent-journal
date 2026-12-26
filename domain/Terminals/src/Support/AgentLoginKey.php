<?php

declare(strict_types=1);

namespace Domain\Terminals\Support;

use Illuminate\Contracts\Encryption\Encrypter;
use SensitiveParameter;

/**
 * The key with which the launcher of a child agent on the user's machine gets the login of its account. The token of
 * the run does not do for that, as the shell commands of the child agent have it too.
 */
final readonly class AgentLoginKey
{
    public function __construct(private Encrypter $encrypter) {}

    /**
     * The key of the run.
     */
    public function of(string $runId): string
    {
        $name = 'subagent-login:'.strtolower($runId);

        return hash_hmac('sha256', $name, $this->encrypter->getKey());
    }

    /**
     * Whether the key is that of the run.
     */
    public function isOf(string $runId, #[SensitiveParameter] string $key): bool
    {
        return hash_equals($this->of($runId), $key);
    }
}
