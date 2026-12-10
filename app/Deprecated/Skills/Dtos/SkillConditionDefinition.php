<?php

declare(strict_types=1);

namespace App\Deprecated\Skills\Dtos;

use App\Deprecated\Skills\Contracts\SkillConditionEvaluator;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Dto;

/**
 * A named condition type a domain or module supplies: its owner-prefixed key, such as plans.active-plan, the schema
 * version of its parameters, the Data class they are read into and the class that evaluates it.
 *
 * @deprecated
 */
final class SkillConditionDefinition extends Dto
{
    /**
     * @param  class-string<Data>  $parameters
     * @param  class-string<SkillConditionEvaluator>  $evaluator
     */
    public function __construct(
        public readonly string $key,
        public readonly int $version,
        public readonly string $parameters,
        public readonly string $evaluator,
    ) {}
}
