<?php

declare(strict_types=1);

namespace Domain\Integrations\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * What the agents of a chat may do with an account: for version control nothing, the repositories on the list of the chat
 * or every one; for another integration nothing, everything once its user allows it, or everything at once.
 */
enum ChatAccountAccess: string
{
    use ComparesSelf;

    case Off = 'off';
    case Chosen = 'chosen';
    case All = 'all';
    case NeedsApproval = 'needs_approval';
    case AtOnce = 'at_once';

    /**
     * The one of the two that lets an agent do less.
     */
    public function stricterWith(self $other): self
    {
        if ($other->reach() < $this->reach()) {
            return $other;
        }

        return $this;
    }

    /**
     * How much it lets an agent do, from nothing to everything.
     */
    private function reach(): int
    {
        return match ($this) {
            self::Off => 0,
            self::Chosen, self::NeedsApproval => 1,
            self::All, self::AtOnce => 2,
        };
    }

    /**
     * The access as a user reads it.
     */
    public function label(): string
    {
        return __("integrations.chat_access.{$this->value}");
    }

    /**
     * What can be set for an account of version control, the least first.
     *
     * @return list<self>
     */
    public static function forRepositories(): array
    {
        return [self::Off, self::Chosen, self::All];
    }

    /**
     * What can be set for an account of another integration, the least first.
     *
     * @return list<self>
     */
    public static function forActions(): array
    {
        return [self::Off, self::NeedsApproval, self::AtOnce];
    }
}
