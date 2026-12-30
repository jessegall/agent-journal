<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Sessions\Enums\GitMoveType;

/**
 * A shell command of Git that moved files, by its type and the driver's own id of the call.
 */
final class GitMove extends JournalDto
{
    public function __construct(public readonly GitMoveType $type, public readonly string $call) {}
}
