<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Exceptions;

use LogicException;

/**
 * No enabled domain offers a resolver of run subjects, which a core domain always does.
 */
final class RunSubjectMissing extends LogicException
{
    public function __construct()
    {
        parent::__construct('No domain offers a RunSubjectResolver.');
    }
}
