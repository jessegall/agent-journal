<?php

declare(strict_types=1);

namespace App\Engine\Shell\Parsing\Exceptions;

use App\Engine\Shell\Parsing\Dtos\Diagnostic;
use App\Engine\Shell\Parsing\Enums\LineOutcome;
use App\Engine\Shell\Parsing\Enums\ShellLimit;
use RuntimeException;

/**
 * Stops reading a shell line: what the line is then, where reading stopped and why.
 */
final class LineRefused extends RuntimeException
{
    private function __construct(public readonly LineOutcome $outcome, public readonly int $position, string $reason)
    {
        parent::__construct($reason);
    }

    /**
     * Refuses a line that is not valid shell at the position.
     */
    public static function invalid(int $position, string $reason): self
    {
        return new self(LineOutcome::Invalid, $position, $reason);
    }

    /**
     * Refuses a line that uses a construct the journal does not read.
     */
    public static function unsupported(int $position, string $reason): self
    {
        return new self(LineOutcome::Unsupported, $position, $reason);
    }

    /**
     * Refuses a line that goes past one of the limits.
     */
    public static function pastLimit(ShellLimit $limit, int $position): self
    {
        return new self(LineOutcome::LimitExceeded, $position, $limit->reason());
    }

    /**
     * Where reading stopped and why.
     */
    public function diagnostic(): Diagnostic
    {
        return Diagnostic::from(['position' => $this->position, 'reason' => $this->getMessage()]);
    }
}
