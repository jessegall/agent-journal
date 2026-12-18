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
     * @param string $lampId the lamp to light
     * @param int $brightness
     * @param bool $isQuiet
     * @param string $colour
     * @return string
     */
    public function light(string $lampId, int $brightness, bool $isQuiet, string $colour = 'white'): string
    {
        $data = LightLampData::from(['brightness' => $brightness, 'colour' => $colour]);
        return $lampId.$data->brightness.$data->colour.($isQuiet ? 'q' : '');
    }
}
