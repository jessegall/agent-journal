<?php

declare(strict_types=1);

namespace App\Engine\Shell\Lines\Data;

use App\Engine\Data\JournalData;

/**
 * The question to Rust how a shell command runs inside the shell executor.
 */
final class WrapQuestionData extends JournalData
{
    /**
     * @param  string  $command
     * @param  bool  $fillsSecrets  whether the executor fills in the value of a secret
     * @param  bool  $marksLine  whether a line that starts programs without the executor gets an id for all of it
     */
    public function __construct(
        public readonly string $command,
        public readonly bool $fillsSecrets,
        public readonly bool $marksLine,
    ) {}
}
