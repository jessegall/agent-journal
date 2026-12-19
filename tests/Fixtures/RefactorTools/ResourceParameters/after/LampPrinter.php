<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\ResourceParameters;

final readonly class LampPrinter
{
    public function __construct(private LampReader $reader) {}

    public function print(): string
    {
        return $this->reader->lineOf((new Lamp())->asResource(), prefix: 'On: ');
    }
}
