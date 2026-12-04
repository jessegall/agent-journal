<?php

declare(strict_types=1);

namespace Tests\Fixtures\DataExits\Data;

use Spatie\LaravelData\Dto;

final class ReceiptLine extends Dto
{
    public function __construct(public readonly int $amount) {}
}
