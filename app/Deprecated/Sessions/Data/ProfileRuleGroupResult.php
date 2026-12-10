<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Data;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;
use App\Deprecated\Sessions\Data\ProfileRuleGroup;

/**
 * The answer to which rules a profile works under: the groups that were read, or that no source of rules answered, so
 * a reader distinguishes rules it could not read from a group known to hold none.
 *
 * @deprecated
 */
#[TypeScript]
final class ProfileRuleGroupResult extends Data
{
    /**
     * @param  list<ProfileRuleGroup>  $groups
     */
    public function __construct(
        #[DataCollectionOf(ProfileRuleGroup::class)]
        public readonly array $groups,
        public readonly bool $isRead,
    ) {}

    /**
     * @param  list<ProfileRuleGroup>  $groups
     */
    public static function read(array $groups): self
    {
        return new self($groups, true);
    }

    public static function unread(): self
    {
        return new self([], false);
    }

    public function isUnread(): bool
    {
        return ! $this->isRead;
    }
}
