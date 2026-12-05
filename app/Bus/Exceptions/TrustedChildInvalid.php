<?php

declare(strict_types=1);

namespace App\Bus\Exceptions;

use App\Bus\Enums\CommandEntry;
use LogicException;

/**
 * Refuses the audited child edges at boot: one declared twice, a child that is no registered command, or a child
 * whose registered entry is not the entry the edge declares.
 */
final class TrustedChildInvalid extends LogicException
{
    public static function repeated(string $builder, string $child): self
    {
        return new self("The trusted edge from {$builder} to {$child} is declared twice; declare each pair once.");
    }

    public static function unknownChild(string $builder, string $child): self
    {
        return new self("The trusted edge from {$builder} names {$child}, which is no registered command.");
    }

    public static function entryDiffers(string $child, CommandEntry $declared, CommandEntry $registered): self
    {
        return new self(
            "The trusted edge to {$child} declares the {$declared->value} entry; the command is registered under {$registered->value}.",
        );
    }
}
