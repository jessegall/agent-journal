<?php

declare(strict_types=1);

namespace Tests\Fixtures\Interfaces\Placed\Contracts;

interface ShipsOrder
{
    public function ship(string $orderId): void;
}
