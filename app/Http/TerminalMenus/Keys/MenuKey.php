<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Keys;

/**
 * A key of a terminal screen: what the screen calls it and the names under which the terminal reads it.
 */
final readonly class MenuKey
{
    /**
     * @param  string  $name
     * @param  list<string>  $input
     */
    private function __construct(private string $name, private array $input) {}

    /**
     * The key that deletes a character or goes back.
     */
    public static function backspace(): self
    {
        return new self('Backspace', ['backspace']);
    }

    /**
     * A letter pressed with Ctrl.
     */
    public static function control(string $letter): self
    {
        return new self('Ctrl+'.strtoupper($letter), ['ctrl+'.strtolower($letter)]);
    }

    /**
     * The arrow down.
     */
    public static function down(): self
    {
        return new self('↓', ['down']);
    }

    /**
     * The key that chooses.
     */
    public static function enter(): self
    {
        return new self('Enter', ['enter']);
    }

    /**
     * Esc.
     */
    public static function escape(): self
    {
        return new self('Esc', ['escape']);
    }

    /**
     * The arrow left.
     */
    public static function left(): self
    {
        return new self('←', ['left']);
    }

    /**
     * A letter, typed small or as a capital.
     */
    public static function letter(string $letter): self
    {
        return new self(strtoupper($letter), ['text:'.strtolower($letter), 'text:'.strtoupper($letter)]);
    }

    /**
     * A key the terminal reads under its own name, such as F12.
     */
    public static function named(string $keyName): self
    {
        return new self($keyName, [strtolower($keyName)]);
    }

    /**
     * The arrow right.
     */
    public static function right(): self
    {
        return new self('→', ['right']);
    }

    /**
     * The space bar.
     */
    public static function space(): self
    {
        return new self('Space', ['text: ']);
    }

    /**
     * The key that goes to the next part.
     */
    public static function tab(): self
    {
        return new self('Tab', ['tab']);
    }

    /**
     * The arrow up.
     */
    public static function up(): self
    {
        return new self('↑', ['up']);
    }

    /**
     * The arrows up and down together.
     */
    public static function upDown(): self
    {
        return new self('↑ ↓', ['up', 'down']);
    }

    /**
     * What a screen calls the key.
     */
    public function name(): string
    {
        return $this->name;
    }

    /**
     * The names under which the terminal reads the key.
     *
     * @return list<string>
     */
    public function input(): array
    {
        return $this->input;
    }
}
