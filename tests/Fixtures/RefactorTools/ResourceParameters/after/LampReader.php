<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\ResourceParameters;

final readonly class LampReader
{
    /**
     * @param  LampResource  $lamp
     * @param  string  $prefix
     * @return string
     */
    public function lineOf(LampResource $lamp, string $prefix): string
    {
        return $prefix.$this->roomOf($lamp->asResource());
    }

    private function roomOf(LampResource $lamp): string
    {
        return $lamp->room_name;
    }
}
