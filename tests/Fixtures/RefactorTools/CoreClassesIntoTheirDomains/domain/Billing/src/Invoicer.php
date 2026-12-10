<?php

declare(strict_types=1);

namespace Domain\Billing;

use App\Warehouse\Dtos\SharedTag;

final readonly class Invoicer
{
    public function __construct(private SharedTag $tag) {}
}
