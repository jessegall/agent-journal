<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Dtos;

use App\Engine\Data\JournalDto;

/**
 * What looking for an account's login file in its folder found.
 */
final class LoginFilePresence extends JournalDto
{
    public function __construct(public readonly bool $isHeld) {}
}
