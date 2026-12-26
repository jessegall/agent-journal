<?php

declare(strict_types=1);

namespace App\Engine\Shell\Lines\Data;

use App\Engine\Data\JournalData;
use App\Engine\Shell\Lines\Enums\ShellDialect;

/**
 * The question to Rust how a shell command is read.
 */
final class ReadQuestionData extends JournalData
{
    /**
     * @param  string  $command
     * @param  ShellDialect  $dialect
     * @param  array<string, list<string>>  $learned  the actions agents gave commands, by the shape of the command
     */
    public function __construct(
        public readonly string $command,
        public readonly ShellDialect $dialect,
        public readonly array $learned,
    ) {}

    /**
     * The same question with the actions agents gave commands.
     *
     * @param  array<string, list<string>>  $learned  by the shape of the command
     * @return self
     */
    public function withLearned(array $learned): self
    {
        return clone ($this, ['learned' => $learned]);
    }
}
