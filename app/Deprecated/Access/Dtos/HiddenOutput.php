<?php

declare(strict_types=1);

namespace App\Deprecated\Access\Dtos;

use App\Deprecated\Mcp\Tools\OutputsReadTool;
use Spatie\LaravelData\Dto;

/**
 * One way a command line would hide output a check or build must keep: the part it hides, what is lost, the operator
 * that hides it, and the command line without it.
 *
 * @deprecated
 */
final class HiddenOutput extends Dto
{
    public function __construct(
        public readonly int $node,
        public readonly string $lost,
        public readonly string $operator,
        public readonly string $correction,
    ) {}

    public function reason(): string
    {
        return sprintf(
            '%s hides the %s of a part whose full output is needed: run %s and read its stored output afterwards with the %s tool.',
            $this->operator,
            $this->lost,
            $this->correction,
            OutputsReadTool::NAME,
        );
    }
}
