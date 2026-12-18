<?php

declare(strict_types=1);

namespace Tests\Fixtures\ForeignMessages\Domain\Shades;

use App\Engine\Docker\Exceptions\ExecStreamFailed;
use Tests\Fixtures\ForeignMessages\Domain\Lamps\Exceptions\LampRefused;

/**
 * A class of the shades domain that throws the lamps domain's refusal, catches it, and throws one of the engine.
 */
final class ShadeKeeper
{
    public function keep(bool $isBroken): void
    {
        if ($isBroken) {
            throw LampRefused::broken();
        }

        try {
            $this->keep(true);
        } catch (LampRefused) {
            throw ExecStreamFailed::refused('exec', 'broken');
        }
    }
}
