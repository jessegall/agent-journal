<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\ApiPlainValues\Domain\Lamps;

use Tests\Fixtures\RefactorTools\ApiPlainValues\Domain\Lamps\Data\LightLampData;

/**
 * The lamps API, whose light takes its own Data.
 */
final readonly class LampsApi
{
    /**
     * Lights the lamp with the values given.
     *
     * @param  string  $lampId  the lamp to light
     * @param  LightLampData  $data
     * @param  bool  $isQuiet
     * @return string
     */
    public function light(string $lampId, LightLampData $data, bool $isQuiet): string
    {
        return $lampId.$data->brightness.$data->colour.($isQuiet ? 'q' : '');
    }
}
