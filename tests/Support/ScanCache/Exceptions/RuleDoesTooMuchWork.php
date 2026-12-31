<?php

declare(strict_types=1);

namespace Tests\Support\ScanCache\Exceptions;

use RuntimeException;

final class RuleDoesTooMuchWork extends RuntimeException
{
    public static function on(string $rule, string $path, int $handed, int $size): self
    {
        return new self(
            "{$rule} looked at {$handed} nodes of {$path}, a file of {$size}: ask NodeIndex once for the kinds of node "
                .'it judges, and search only the part of the tree it needs.',
        );
    }
}
