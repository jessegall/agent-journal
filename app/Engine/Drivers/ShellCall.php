<?php

declare(strict_types=1);

namespace App\Engine\Drivers;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;

/**
 * A shell command a program runs through its shell tool: the id of the tool call (the journal's own for a request, the
 * driver's for a finish, none when the driver gave none), the command line and what it printed, none before it ran.
 */
final readonly class ShellCall
{
    /**
     * @param  string  $command
     * @param  Option<string>  $output
     * @param  Option<string>  $toolCallId
     */
    public function __construct(
        public string $command,
        public Option $output = new None(),
        public Option $toolCallId = new None(),
    ) {}

    /**
     * A command the program wants to run: it has printed nothing yet.
     */
    public static function requested(string $toolCallId, string $command): self
    {
        return new self($command, toolCallId: new Some($toolCallId));
    }

    /**
     * The same command under another tool call id.
     */
    public function withToolCallId(string $toolCallId): self
    {
        return clone ($this, ['toolCallId' => new Some($toolCallId)]);
    }
}
