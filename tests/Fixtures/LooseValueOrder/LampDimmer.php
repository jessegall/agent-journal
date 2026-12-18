<?php

declare(strict_types=1);

namespace Tests\Fixtures\LooseValueOrder;

final class LampDimmer
{
    public function dim(int $percent, LampData $data): void {}
}
