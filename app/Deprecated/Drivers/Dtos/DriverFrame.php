<?php

declare(strict_types=1);

namespace App\Deprecated\Drivers\Dtos;

use App\Deprecated\Drivers\Enums\DriverFrameType;
use Spatie\LaravelData\Dto;

/**
 * What one line a kept provider wrote means: its type, and the text it carries, such as the final reply.
 *
 * @deprecated
 */
final class DriverFrame extends Dto
{
    public function __construct(
        public readonly DriverFrameType $type,
        public readonly string $text = '',
    ) {}
}
