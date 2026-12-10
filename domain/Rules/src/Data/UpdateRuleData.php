<?php

declare(strict_types=1);

namespace Domain\Rules\Data;

use Domain\Rules\Enums\RuleStatus;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;

/**
 * What changes on a rule: each part left out stays as it is.
 */
final class UpdateRuleData extends Data
{
    public function __construct(
        #[Max(2000)]
        public readonly string|Optional $text = new Optional(),
        public readonly RuleStatus|Optional $status = new Optional(),
    ) {}
}
