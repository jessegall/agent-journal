<?php

declare(strict_types=1);

namespace App\Connections\Data;

use Spatie\LaravelData\Dto;

/**
 * One task of an environment as a terminal's overview names it: its number and title.
 */
final class EnvironmentTask extends Dto
{
    public function __construct(public readonly int $number, public readonly string $title) {}
}
