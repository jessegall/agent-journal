<?php

declare(strict_types=1);

namespace App\Support\Pipelines\Data;

use Spatie\LaravelData\Data;
use Spatie\LaravelData\Dto;

/**
 * The answer of one sent call, and whether it is printed on one line.
 */
final class ApiAnswer extends Dto
{
    public function __construct(public readonly Data $answer, public readonly bool $isOneLine) {}
}
