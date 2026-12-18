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
     * @param  int  $lowestPercent  from the config
     * @param  LampData  $data
     * @return void
     */
    public function dim(int $lowestPercent, LampData $data): void
    {
        $this->save();
    }
}
