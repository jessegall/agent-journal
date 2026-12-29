<?php

declare(strict_types=1);

namespace App\Http\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Enums\Icon;
use App\Http\Data\PageActionData;
use Illuminate\Support\Str;

/**
 * An outside service of a domain as it stands in the list of integrations.
 */
final class ListedIntegration extends JournalDto
{
    /**
     * @param  string  $key
     * @param  string  $name
     * @param  string  $line  what it is for, and how it is now
     * @param  Icon  $icon
     * @param  bool  $needsUser
     * @param  Option<PageActionData>  $action  the button beside it; none while there is nothing to press
     */
    public function __construct(
        public readonly string $key,
        public readonly string $name,
        public readonly string $line,
        public readonly Icon $icon,
        public readonly bool $needsUser,
        public readonly Option $action = new None(),
    ) {}

    /**
     * Whether its name holds the words.
     */
    public function isNamed(string $words): bool
    {
        return Str::contains($this->name, $words, ignoreCase: true);
    }
}
