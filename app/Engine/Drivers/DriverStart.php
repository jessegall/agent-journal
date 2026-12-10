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
     */
    public function __construct(
        public string $accountId,
        public string $model,
        public string $workingDirectory,
        public Option $resumedSessionId,
        public string $newSessionId,
    ) {}
}
