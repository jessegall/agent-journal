<?php

declare(strict_types=1);

namespace App\Engine\Domains\Exceptions;

use LogicException;

/**
 * A child model was read on its own instead of through its root.
 */
final class ChildModelReadRefused extends LogicException
{
    /**
     * Fails for a child model read on its own instead of through its root.
     */
    public static function for(string $child): self
    {
        return new self("{$child} is a child: read it through its root's relation, never on its own.");
    }

    /**
     * Fails for a child model read under a record that is not its root.
     */
    public static function underAnother(string $child, string $root, string $given): self
    {
        return new self("{$child} is a child of {$root}, so it is not read under {$given}.");
    }
}
