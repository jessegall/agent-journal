<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Exceptions;

use LogicException;

/**
 * No enabled domain offers a resolver of run subjects, which a core domain always does.
 */
final class RunSubjectMissing extends LogicException
{
    /**
     * The fault that no domain names its resolver.
     */
    public static function unresolved(): self
    {
        return new self('No domain offers a RunSubjectResolver.');
    }
}
