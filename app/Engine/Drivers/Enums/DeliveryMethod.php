<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * How a waiting message reaches a program in a terminal and starts its turn: by typing into the terminal, through a
 * channel of the program, through a hook the program runs in the background, or by queueing a line for its conversation.
 */
enum DeliveryMethod: string
{
    use ComparesSelf;
    case Typing = 'typing';
    case Channel = 'channel';
    case BackgroundHook = 'background_hook';
    case Queue = 'queue';

    /**
     * The way in words, as the terminal settings show it.
     */
    public function label(): string
    {
        return match ($this) {
            self::Typing => __('core.engine.drivers.delivery_method.label.typing'),
            self::Channel => __('core.engine.drivers.delivery_method.label.channel'),
            self::BackgroundHook => __('core.engine.drivers.delivery_method.label.background_hook'),
            self::Queue => __('core.engine.drivers.delivery_method.label.queue'),
        };
    }

    /**
     * Whether the way works only in a terminal that can type into the program.
     */
    public function needsTyping(): bool
    {
        return $this->is(self::Typing);
    }
}
