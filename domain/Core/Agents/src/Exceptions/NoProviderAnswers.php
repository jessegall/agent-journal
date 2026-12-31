<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Exceptions;

use RuntimeException;

/**
 * No model and no account the agent may use answers its turn now.
 */
final class NoProviderAnswers extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('No provider answers the turn.');
    }
}
