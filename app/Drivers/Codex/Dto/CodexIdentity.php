<?php

declare(strict_types=1);

namespace App\Drivers\Codex\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * Who Codex's identity token says signed in.
 */
final class CodexIdentity extends JournalDto
{
    /**
     * @param  Option<string>  $email
     */
    public function __construct(public readonly Option $email = new None()) {}
}
