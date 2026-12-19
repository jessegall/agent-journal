<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\ResourceParameters;

final readonly class LampReader
{
    /**
     * @param  Lamp  $lamp
     * @param  string  $prefix
     * @return string
     */
    public function lineOf(Lamp $lamp, string $prefix): string
    {
        return $prefix.$this->roomOf($lamp);
    }

    private function roomOf(Lamp $lamp): string
    {
        return $lamp->room_name;
    }
}
