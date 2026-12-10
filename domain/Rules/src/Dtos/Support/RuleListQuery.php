<?php

declare(strict_types=1);

namespace Domain\Rules\Dtos\Support;

use Domain\Rules\Enums\RuleStatus;

/**
 * Which rules a list holds: a text search and the statuses to keep (none keeps every status).
 *
 * @deprecated
 */
final readonly class RuleListQuery
{
    /**
     * @param  list<RuleStatus>  $statuses
     */
    public function __construct(
        public string $search,
        public array $statuses,
    ) {}
}
