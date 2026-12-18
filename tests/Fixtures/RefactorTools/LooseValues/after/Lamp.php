<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\LooseValues;

use Illuminate\Database\Eloquent\Model;

/**
 * A lamp whose dim takes a loose value before its Data.
 */
final class Lamp extends Model
{
    /**
     * Dims the lamp, and never below the lowest percent.
     *
     * @param LampData $data
     * @param int $lowestPercent from the config
     * @return void
     */
    public function dim(LampData $data, int $lowestPercent): void
    {
        $this->save();
    }
}
