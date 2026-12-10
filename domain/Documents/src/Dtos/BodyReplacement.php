<?php

declare(strict_types=1);

namespace Domain\Documents\Dtos;

use Spatie\LaravelData\Dto;

/**
 * A draft edit that replaces the whole body.
 *
 * @deprecated
 */
final class BodyReplacement extends Dto
{
    public function __construct(public readonly string $body) {}
}
