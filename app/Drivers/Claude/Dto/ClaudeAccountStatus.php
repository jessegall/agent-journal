<?php

declare(strict_types=1);

namespace App\Drivers\Claude\Dto;

use App\Engine\Data\JournalDto;

/**
 * What Claude's own status output says about whoever signed in.
 */
final class ClaudeAccountStatus extends JournalDto
{
    public function __construct(public readonly string|null $email = null) {}
}
