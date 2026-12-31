<?php

declare(strict_types=1);

namespace Domain\Terminals\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * What a terminal waits for before it goes on with the account chosen for its agent.
 */
enum AccountChangeWait: string
{
    use ComparesSelf;

    case Turn = 'turn';
    case Question = 'question';
    case Process = 'process';
    case Typing = 'typing';
    case Reopening = 'reopening';

    /**
     * The words the menu of the agent shows for it.
     */
    public function label(): string
    {
        return match ($this) {
            self::Turn => __('terminals.account_change.turn'),
            self::Question => __('terminals.account_change.question'),
            self::Process => __('terminals.account_change.process'),
            self::Typing => __('terminals.account_change.typing'),
            self::Reopening => __('terminals.account_change.reopening'),
        };
    }
}
