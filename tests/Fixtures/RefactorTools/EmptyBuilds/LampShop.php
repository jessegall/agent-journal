<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\EmptyBuilds;

final class LampShop
{
    /**
     * @param  class-string<LampData>  $class
     * @return list<mixed>
     */
    public function lamps(string $class): array
    {
        return [
            LampData::from([]),
            LampInput::from([]),
            LampResource::from([]),
            $class::from([]),
            LampData::from(),
            LampData::from(['name' => 'Desk lamp']),
            LampBox::from([]),
        ];
    }
}
