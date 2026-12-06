<?php

declare(strict_types=1);

namespace App\Docker\Dtos;

use Spatie\LaravelData\Dto;

/**
 * A container Docker holds, with the start it was created from, so a later step can check it against that start.
 */
final class CreatedContainer extends Dto
{
    public function __construct(
        public readonly Container $container,
        public readonly ContainerStart $start,
    ) {}
}
