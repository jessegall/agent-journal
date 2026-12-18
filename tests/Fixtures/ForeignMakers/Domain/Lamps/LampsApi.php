<?php

declare(strict_types=1);

namespace Tests\Fixtures\ForeignMakers\Domain\Lamps;

use Tests\Fixtures\ForeignMakers\Domain\Lamps\Data\LightLampData;

/**
 * The lamps API: one method takes its own Data, the other the plain value and builds the Data itself.
 */
final readonly class LampsApi
{
    /**
     * Lights the lamp with the values given.
     */
    public function light(string $lampId, LightLampData $data): string
    {
        return $lampId.$data->brightness;
    }

    /**
     * Lights the lamp at the brightness.
     */
    public function lightAt(string $lampId, int $brightness): string
    {
        $data = LightLampData::from($brightness);

        return $lampId.$data->brightness;
    }
}
