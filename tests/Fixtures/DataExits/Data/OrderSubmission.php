<?php

declare(strict_types=1);

namespace Tests\Fixtures\DataExits\Data;

use Spatie\LaravelData\Dto;

/**
 * Posted to the warehouse as a request body, so it is a Data.
 */
final class OrderSubmission extends Dto
{
    public function __construct(public readonly string $orderNumber) {}
}
