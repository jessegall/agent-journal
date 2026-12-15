<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Actions;

use App\Http\TerminalMenus\Keys\MenuKey;
use Override;

/**
 * An action on another key than its usual one, such as Edit on E.
 */
final readonly class KeyedAction extends MenuAction
{
    public function __construct(private MenuAction $action, private MenuKey $givenKey) {}

    #[Override]
    public function name(): string
    {
        return $this->action->name();
    }

    #[Override]
    public function label(): string
    {
        return $this->action->label();
    }

    #[Override]
    public function key(): MenuKey
    {
        return $this->givenKey;
    }

    #[Override]
    public function values(): array
    {
        return $this->action->values();
    }
}
