<?php

declare(strict_types=1);

namespace App\Processes\Dtos;

use Spatie\LaravelData\Dto;

/**
 * The program a command names, by its canonical family (git, php, acme) beside the token the agent wrote
 * (/usr/bin/git, php8.3): equivalent spellings share the family, and the original stays for execution and audit.
 */
final class ProgramIdentity extends Dto
{
    public function __construct(public readonly string $family, public readonly string $original) {}

    public function isSameProgram(self $other): bool
    {
        return $this->family === $other->family;
    }
}
