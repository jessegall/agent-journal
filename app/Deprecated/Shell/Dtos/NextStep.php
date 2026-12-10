<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Dtos;

use App\Deprecated\Shell\Enums\RequestStatus;
use Spatie\LaravelData\Dto;

/**
 * Where a command request stands, what it still owes, and the exact next allowed command.
 *
 * @deprecated
 */
final class NextStep extends Dto
{
    /**
     * @param  list<string>  $steps
     */
    public function __construct(
        public readonly RequestStatus $status,
        public readonly array $steps,
        public readonly string $command,
    ) {}
}
