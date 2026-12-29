<?php

declare(strict_types=1);

namespace App\Http\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * How a field of a creation form is filled: typed, chosen from options or picked.
 */
enum CreationFieldType: string
{
    use ComparesSelf;
    case Text = 'text';
    case Password = 'password';
    case Multiline = 'multiline';
    case Choice = 'choice';
    case Choices = 'choices';
    case Component = 'component';
    case Files = 'files';
    case Toggle = 'toggle';
    case Time = 'time';
    case Cards = 'cards';
    case SwitchLine = 'switch_line';

    /**
     * Whether a terminal can show a field of the type: one line of text, or a choice of one or more.
     */
    public function isShownInTerminal(): bool
    {
        return match ($this) {
            self::Text, self::Choice, self::Choices => true,
            self::Password, self::Multiline, self::Files, self::Toggle, self::Component, self::Time, self::Cards, self::SwitchLine => false,
        };
    }
}
