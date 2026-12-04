<?php

declare(strict_types=1);

namespace Domain\Rules\Data;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One page of rules, newest first, with the page the domain settled on, and the selected rule: absent when none was
 * asked for, missing when it does not exist.
 */
#[TypeScript]
final class RuleList extends Data
{
    /**
     * @param  list<RuleView>  $rules
     */
    public function __construct(
        #[DataCollectionOf(RuleView::class)]
        public readonly array $rules,
        public readonly int $page,
        public readonly int $lastPage,
        public readonly int $total,
        public readonly RuleView|Optional $selected,
        public readonly bool $isSelectionMissing,
    ) {}
}
