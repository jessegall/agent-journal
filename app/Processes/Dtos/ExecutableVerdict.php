<?php

declare(strict_types=1);

namespace App\Processes\Dtos;

use Spatie\LaravelData\Dto;

/**
 * Whether the executable a command would run is the one its binding trusts; a refusal keeps the canonical name and
 * the path that did not match, none when the
 * program resolves nowhere.
 */
final class ExecutableVerdict extends Dto
{
    public function __construct(
        public readonly bool $isTrusted,
        public readonly ProgramIdentity $program,
        public readonly string|null $resolvedPath,
        public readonly string $reason,
    ) {}
}
