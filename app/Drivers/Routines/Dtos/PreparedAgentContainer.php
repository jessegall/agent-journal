<?php

declare(strict_types=1);

namespace App\Drivers\Routines\Dtos;

use App\Drivers\Routines\Data\ContainerReference;
use Spatie\LaravelData\Dto;

final class PreparedAgentContainer extends Dto
{
    public function __construct(
        public readonly ContainerReference $container,
        public readonly bool $needsStart,
    ) {}
}
