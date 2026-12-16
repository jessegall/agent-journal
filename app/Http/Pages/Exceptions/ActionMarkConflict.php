<?php

declare(strict_types=1);

namespace App\Http\Pages\Exceptions;

use LogicException;

/**
 * Refuses a journal whose tools do not each have exactly one action that says how a request for them is shown.
 */
final class ActionMarkConflict extends LogicException
{
    /**
     * Refuses a tool two actions claim.
     */
    public static function twoActions(string $tool, string $first, string $second): self
    {
        return new self("{$tool} is claimed by both {$first} and {$second}: give it one action.");
    }

    /**
     * Refuses an action key two domains declare.
     */
    public static function sameKey(string $key, string $first, string $second): self
    {
        return new self("The action key {$key} is declared by both {$first} and {$second}: give each its own key.");
    }

    /**
     * Refuses a tool no action covers, as its domain declares no default.
     */
    public static function noAction(string $tool, string $owner): self
    {
        return new self("{$tool} of {$owner} has no action: give {$owner} a default action in actionMarks().");
    }

    /**
     * Refuses a tool name two tool classes share.
     */
    public static function twoTools(string $name, string $first, string $second): self
    {
        return new self("The tool name {$name} is used by both {$first} and {$second}.");
    }
}
