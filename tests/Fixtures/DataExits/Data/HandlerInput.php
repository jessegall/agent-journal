<?php

declare(strict_types=1);

namespace Tests\Fixtures\DataExits\Data;

use Spatie\LaravelData\Dto;

/**
 * Used only inside the code, and rightly a Dto.
 */
final class HandlerInput extends Dto
{
    public function __construct(public readonly string $search) {}
}
