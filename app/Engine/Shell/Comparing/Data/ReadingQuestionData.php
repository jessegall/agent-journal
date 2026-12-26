<?php

declare(strict_types=1);

namespace App\Engine\Shell\Comparing\Data;

use App\Engine\Data\JournalData;
use App\Engine\Shell\Parsing\Enums\ShellDialect;

/**
 * A command for the program that answers hooks to read, with the actions agents gave for the commands in it.
 */
final class ReadingQuestionData extends JournalData
{
    /**
     * @param  string  $command
     * @param  ShellDialect  $dialect
     * @param  array<string, list<string>>  $learned  the names of the actions agents gave, by the shape of the command
     * @param  bool  $fillsSecrets  whether the wrapper puts the value of a secret in the place of its token
     * @param  bool  $marksLine  whether a line that starts programs outside the wrapper gets an id
     */
    public function __construct(
        public readonly string $command,
        public readonly ShellDialect $dialect,
        public readonly array $learned,
        public readonly bool $fillsSecrets = true,
        public readonly bool $marksLine = true,
    ) {}
}
