<?php

declare(strict_types=1);

namespace Domain\Chat\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * What a docked card's menu does to its card in this tab: fold or open its body, float it as a window or dock it back,
 * and move or resize its window.
 */
enum WindowOperation: string
{
    use ComparesSelf;
    case Fold = 'fold';
    case Expand = 'expand';
    case Undock = 'undock';
    case DockBack = 'dock-back';
    case Move = 'move';
    case Resize = 'resize';

    /**
     * The words the menu shows for the operation.
     */
    public function label(): string
    {
        return match ($this) {
            self::Fold => __('chat.window_operation.fold'),
            self::Expand => __('chat.window_operation.expand'),
            self::Undock => __('chat.window_operation.undock'),
            self::DockBack => __('chat.window_operation.dock_back'),
            self::Move => __('chat.window_operation.move'),
            self::Resize => __('chat.window_operation.resize'),
        };
    }
}
