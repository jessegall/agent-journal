<?php

declare(strict_types=1);

namespace Domain\Rules\Dtos\Support;

use App\Support\Resolver\RecordPage;

/**
 * One page of a list of rules.
 *
 * @deprecated
 */
final readonly class RuleListPageSelection
{
    public function __construct(
        public RuleListQuery $list,
        public RecordPage $page,
    ) {}
}
