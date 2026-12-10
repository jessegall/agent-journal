<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Data;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;
use App\Deprecated\Sessions\Data\ProfileRule;

/**
 * A named group of the rules a profile works under; a group read with no rules in it holds none.
 *
 * @deprecated
 */
#[TypeScript]
final class ProfileRuleGroup extends Data
{
    /**
     * @param  list<ProfileRule>  $rules
     */
    public function __construct(
        public readonly string $label,
        #[DataCollectionOf(ProfileRule::class)]
        public readonly array $rules,
    ) {}
}
