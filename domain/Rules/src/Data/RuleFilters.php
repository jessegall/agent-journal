<?php

declare(strict_types=1);

namespace Domain\Rules\Data;

use Domain\Rules\Enums\RuleStatus;
use Spatie\LaravelData\Dto;

/**
 * Which rules to list: a text search, the page, and the rule selected for reading, if any. Web turns its validated
 * input into this; the domain owns what each filter means.
 */
final class RuleFilters extends Dto
{
    public const int PAGE_SIZE = 30;

    public function __construct(
        public readonly string $search = '',
        public readonly int $page = 1,
        public readonly string|null $selectedRuleId = null,
        public readonly RuleStatus|null $status = null,
        public readonly int $perPage = self::PAGE_SIZE,
    ) {}
}
