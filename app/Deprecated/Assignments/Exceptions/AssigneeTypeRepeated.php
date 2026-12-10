<?php

declare(strict_types=1);

namespace App\Deprecated\Assignments\Exceptions;

use LogicException;

/**
 * @deprecated
 */
final class AssigneeTypeRepeated extends LogicException
{
    public static function for(string $type): self
    {
        return new self("The assignee type {$type} is declared twice; one owner answers for it.");
    }
}
