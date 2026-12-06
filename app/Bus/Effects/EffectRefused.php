<?php

declare(strict_types=1);

namespace App\Bus\Effects;

use LogicException;

final class EffectRefused extends LogicException
{
    public static function for(string $step, string $reason): self
    {
        return new self("Effect refused in {$step}: {$reason}.");
    }
}
