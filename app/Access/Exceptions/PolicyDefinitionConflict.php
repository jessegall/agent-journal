<?php

declare(strict_types=1);

namespace App\Access\Exceptions;

use RuntimeException;

final class PolicyDefinitionConflict extends RuntimeException
{
    public static function forModel(string $model, string $firstOwner, string $secondOwner): self
    {
        return new self(
            "{$firstOwner} and {$secondOwner} both register a policy for {$model}; one owner guards one model.",
        );
    }

    public static function forPolicy(string $policy, string $firstOwner, string $secondOwner): self
    {
        return new self("{$firstOwner} and {$secondOwner} both register the policy {$policy}; register it once.");
    }

    public static function forName(string $name, string $first, string $second): self
    {
        return new self("{$first} and {$second} share the name {$name}, which stored grants keep; rename one.");
    }

    public static function forRecordPolicy(string $model, string $first, string $second): self
    {
        return new self("{$first} and {$second} are both record policies for {$model}; one model has one.");
    }

    public static function forGate(string $model, string $policy, string $resolved): self
    {
        return new self("Laravel resolves {$resolved} for {$model}, but the journal registered {$policy} for it.");
    }

    /**
     * @param  'owner-only'|'coordinator-only'|'not-for-read-only'  $restriction
     */
}
