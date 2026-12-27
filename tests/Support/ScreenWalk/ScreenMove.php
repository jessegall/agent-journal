<?php

declare(strict_types=1);

namespace Tests\Support\ScreenWalk;

/**
 * One action a user can take on an installer screen: choose one of its rows or press one of its keys, with the keys a
 * terminal session presses for it and the type of action the screen names for it.
 */
final readonly class ScreenMove
{
    /**
     * The action types that end the script or step back out of a screen.
     */
    private const array LEAVING = ['quit', 'go_back', 'close', 'cancel'];

    /**
     * The action of waiting on a screen that goes on by itself.
     */
    public const string WAIT = 'wait';

    /**
     * @param  string  $key
     * @param  string  $label
     * @param  list<string>  $presses
     * @param  string  $action
     * @param  bool  $mayBeHidden  whether its row shows only while a value of the screen holds something
     */
    public function __construct(
        public string $key,
        public string $label,
        public array $presses,
        public string $action,
        public bool $mayBeHidden = false,
    ) {}

    /**
     * The move of waiting until the screen goes on by itself.
     */
    public static function waiting(): self
    {
        return new self(self::WAIT, 'waits', [], self::WAIT);
    }

    /**
     * Whether the move ends the script.
     */
    public function isQuit(): bool
    {
        return $this->action === 'quit';
    }

    /**
     * Whether the move ends the script or steps back out of its screen.
     */
    public function isLeaving(): bool
    {
        return in_array($this->action, self::LEAVING, true);
    }
}
