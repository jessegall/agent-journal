<?php

declare(strict_types=1);

namespace Domain\Scripts\Dtos;

use Domain\Scripts\Contracts\ScriptExecution;
use Spatie\LaravelData\Dto;

/**
 * @deprecated
 */
final class RunContext extends Dto
{
    public function __construct(public readonly ScriptExecution $execution) {}
}
