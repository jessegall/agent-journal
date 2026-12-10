<?php

declare(strict_types=1);

namespace Domain\Problems\Contracts;

use PhpOption\Option;

/**
 * What the owner changes on the problems: one action on one problem, or one action on all of them.
 *
 * @deprecated
 */
interface ProblemChange
{
    /**
     * @return Option<string>
     */
    public function problemId(): Option;
}
