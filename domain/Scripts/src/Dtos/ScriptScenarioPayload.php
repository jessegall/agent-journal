<?php

declare(strict_types=1);

namespace Domain\Scripts\Dtos;

use Spatie\LaravelData\Dto;

/**
 * @deprecated
 */
final class ScriptScenarioPayload extends Dto
{
    /**
     * @param  array<array-key, mixed>  $fields
     */
    public function __construct(public readonly array $fields) {}
}
