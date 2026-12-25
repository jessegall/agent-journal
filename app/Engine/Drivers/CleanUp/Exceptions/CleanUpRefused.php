<?php

declare(strict_types=1);

namespace App\Engine\Drivers\CleanUp\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;
use App\Engine\Drivers\CleanUp\CleanUpAnswer;

/**
 * A clean-up of an agent that would lose something, or that comes too early.
 */
final class CleanUpRefused extends DomainRefusal
{
    /**
     * Refuses with every reason of the answer.
     */
    public static function because(CleanUpAnswer $answer): self
    {
        return new self('clean_up.kept', implode(' ', $answer->texts()));
    }
}
