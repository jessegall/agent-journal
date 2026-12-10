<?php

declare(strict_types=1);

namespace Domain\Rules\Exceptions;

use App\Bus\Contracts\CommandRefusal;
use App\Support\Exceptions\Concerns\ThrowsLater;
use RuntimeException;

/**
 * No rule has the id asked for; the message is safe to show.
 *
 * @deprecated
 */
final class RuleMissing extends RuntimeException implements CommandRefusal
{
    /**
     * @use ThrowsLater<RuleMissing>
     */
    use ThrowsLater;

    public static function withId(string $ruleId): self
    {
        return new self("Rule {$ruleId} does not exist.");
    }
}
