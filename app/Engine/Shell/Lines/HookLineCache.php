<?php

declare(strict_types=1);

namespace App\Engine\Shell\Lines;

use App\Engine\Options\Option;
use App\Engine\Shell\Lines\Dto\ShellLine;
use Illuminate\Container\Attributes\Scoped;

/**
 * The shell lines of the hooks that are handled now, so each is read once however often the states get the hook.
 */
#[Scoped]
final class HookLineCache
{
    /**
     * @var array<string, ShellLine> by the command as it was written
     */
    private array $lines = [];

    /**
     * Keeps the line for everything that handles its hook.
     */
    public function add(ShellLine $line): void
    {
        $this->lines[$line->source] = $line;
    }

    /**
     * The line of the command; none when no hook brought it.
     *
     * @param  string  $command
     * @return Option<ShellLine>
     */
    public function find(string $command): Option
    {
        return Option::fromArraysValue($this->lines, $command);
    }
}
