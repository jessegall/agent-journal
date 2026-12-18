<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\ApiPlainValues\Domain\Shades;

use Tests\Fixtures\RefactorTools\ApiPlainValues\Domain\Lamps\Data\LightLampData;
use Tests\Fixtures\RefactorTools\ApiPlainValues\Domain\Lamps\LampsApi;

/**
 * Lights lamps through their API: with the Data made in the call, made just before it, and kept for a second read.
 */
final readonly class ShadeKeeper
{
    public function __construct(private LampsApi $lamps) {}

    /**
     * Lights the lamp at the brightness.
     */
    public function lightAt(string $lampId, int $brightness): string
    {
        return $this->lamps->light($lampId, LightLampData::from(['brightness' => $brightness]), true);
    }

    /**
     * Lights the lamp with a Data made just before the call.
     */
    public function lightMade(string $lampId): string
    {
        $data = LightLampData::from(['brightness' => 2, 'colour' => 'red']);

        return $this->lamps->light($lampId, $data, false);
    }

    /**
     * Lights the lamp with a Data it reads again, which the tool lists.
     */
    public function lightKept(string $lampId): string
    {
        $data = LightLampData::from(['brightness' => 4]);

        return $this->lamps->light($lampId, $data, false).$data->colour;
    }
}
