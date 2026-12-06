<?php

declare(strict_types=1);

namespace App\Bus\Pipes;

use App\Bus\Contracts\Pipe;
use App\Bus\Effects\EffectSettlement;

final class DrainEffect implements Pipe
{
    public function handle(EffectSettlement $settlement): EffectSettlement
    {
        $settlement->drain();

        return $settlement;
    }
}
