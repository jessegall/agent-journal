<?php

declare(strict_types=1);

namespace App\Scripts\Data;

use App\Scripts\Contracts\ScriptExecution;
use Spatie\LaravelData\Dto;

final class RunContext extends Dto
{
    public function __construct(public readonly ScriptExecution $execution) {}
}
