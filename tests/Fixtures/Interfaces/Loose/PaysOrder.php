<?php

declare(strict_types=1);

namespace Tests\Fixtures\Interfaces\Loose;

interface PaysOrder
{
    public function pay(string $orderId): void;
}
