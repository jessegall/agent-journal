<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Extensions\Enums\ExtensionFetchState;
use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * The last look a user asked for: the link's repository and host, and how it stands.
 */
final class ExtensionFetchNote extends JournalDto
{
    /**
     * @param  ExtensionFetchState  $state
     * @param  string  $repository  such as wren/ticket-board
     * @param  string  $host
     * @param  list<string>  $accounts  those tried when nothing was found
     * @param  list<array{id: string, name: string, login: string}>  $choices  the accounts to choose from
     * @param  Option<string>  $versionId  of what was found
     * @param  Option<string>  $asked  the id the page gave the look
     * @param  Option<string>  $link  as it was asked
     */
    public function __construct(
        public readonly ExtensionFetchState $state,
        public readonly string $repository,
        public readonly string $host,
        public readonly array $accounts = [],
        public readonly array $choices = [],
        public readonly Option $versionId = new None(),
        public readonly Option $asked = new None(),
        public readonly Option $link = new None(),
    ) {}
}
