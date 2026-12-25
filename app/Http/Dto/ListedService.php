<?php

declare(strict_types=1);

namespace App\Http\Dto;

use App\Engine\Data\JournalDto;
use App\Enums\Icon;

/**
 * An outside service of a domain as it stands in the list of integrations.
 */
final class ListedService extends JournalDto
{
    /**
     * @param  string  $key
     * @param  string  $name
     * @param  string  $line  what it is for, and how it is now
     * @param  Icon  $icon
     * @param  bool  $needsUser
     */
    public function __construct(
        public readonly string $key,
        public readonly string $name,
        public readonly string $line,
        public readonly Icon $icon,
        public readonly bool $needsUser,
    ) {}
}
