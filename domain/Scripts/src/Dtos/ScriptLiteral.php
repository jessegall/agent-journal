<?php

declare(strict_types=1);

namespace Domain\Scripts\Dtos;

use Spatie\LaravelData\Dto;

/**
 * @deprecated
 */
final class ScriptLiteral extends Dto
{
    public function __construct(public readonly mixed $value) {}
}
