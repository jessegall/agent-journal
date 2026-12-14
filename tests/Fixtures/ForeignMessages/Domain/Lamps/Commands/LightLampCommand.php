<?php

declare(strict_types=1);

namespace Tests\Fixtures\ForeignMessages\Domain\Lamps\Commands;

final readonly class LightLampCommand
{
    public function __construct(public string $lampId) {}

    public static function ofShade(string $shadeId): self
    {
        return new self("lamp-of-{$shadeId}");
    }
}
