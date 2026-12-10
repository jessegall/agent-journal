<?php

declare(strict_types=1);

namespace Domain\Documents\Dtos;

use Spatie\LaravelData\Dto;

/**
 * A draft edit that changes the title and the abstract.
 *
 * @deprecated
 */
final class DetailsChange extends Dto
{
    public function __construct(public readonly string $title, public readonly string $abstract) {}
}
