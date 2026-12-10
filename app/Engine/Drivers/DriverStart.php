<?php

declare(strict_types=1);

namespace App\Engine\Drivers;

use PhpOption\Option;

/**
 * What a program starts with: the account it runs on, its model, its working directory, and the provider session it
 * resumes or the new session id it opens.
 */
final readonly class DriverStart
{
    /**
     * @param  Option<string>  $resumedSessionId
     * @param  array<string, string>  $environment  what the program finds in its environment, such as its hook token
     * @param  Option<string>  $accountId  the account whose login the program runs with; none for none
     */
    public function __construct(
        public Option $accountId,
        public string $model,
        public string $workingDirectory,
        public Option $resumedSessionId,
        public string $newSessionId,
        public array $environment = [],
    ) {}

    /**
     * The same start with more in the program's environment.
     *
     * @param  array<string, string>  $environment
     */
    public function withEnvironment(array $environment): self
    {
        return clone ($this, ['environment' => [...$this->environment, ...$environment]]);
    }
}
