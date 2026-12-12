<?php

declare(strict_types=1);

namespace App\Drivers\Codex\Dtos;

use App\Engine\Data\JournalDto;

/**
 * Who Codex's identity token says signed in.
 */
final class CodexIdentity extends JournalDto
{
    public function __construct(public readonly string|null $email = null) {}
}
