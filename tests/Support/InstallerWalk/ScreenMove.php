<?php

declare(strict_types=1);

namespace Tests\Support\InstallerWalk;

/**
 * One action a user can take on an installer screen: choose one of its rows or press one of its keys, with the keys a
 * terminal session presses for it and the type of action the screen names for it.
 */
final readonly class ScreenMove
{
    /**
     * The action types that end the installer or step back out of a screen.
     */
    private const array LEAVING = [
        'quit',
        'go_back',
        'close',
        'cancel',
    ];

    /**
     * The action types that go on, back or out, which every screen shares.
     */
    private const array COMMON = [
        'quit',
        'go_back',
        'close',
        'cancel',
        'choose',
        'go_on',
        'start',
        'try_again',
        'set_value',
    ];

    /**
     * @param  string  $key
     * @param  string  $label
     * @param  list<string>  $presses
     * @param  string  $action
     */
    public function __construct(
        public string $key,
        public string $label,
        public array $presses,
        public string $action,
    ) {}

    /**
     * Whether the move ends the installer.
     */
    public function isQuit(): bool
    {
        return $this->action === 'quit';
    }

    /**
     * Whether the move does something of its screen's own, such as showing details or starting over, which may open a
     * screen no other move opens.
     */
    public function isScreenAction(): bool
    {
        return ! in_array($this->action, self::COMMON, true);
    }

    /**
     * Whether the move ends the installer or steps back out of its screen.
     */
    public function isLeaving(): bool
    {
        return in_array($this->action, self::LEAVING, true);
    }
}
