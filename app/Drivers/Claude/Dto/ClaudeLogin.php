<?php

declare(strict_types=1);

namespace App\Drivers\Claude\Dto;

use App\Engine\Attributes\RawData;
use App\Engine\Data\JournalDto;
use App\Engine\Options\Option;

/**
 * Claude's login file as it is read: the tokens of whoever signed in.
 */
final class ClaudeLogin extends JournalDto
{
    /**
     * @param  array<string, mixed>  $claudeAiOauth
     */
    public function __construct(
        #[RawData('the sign-in as Claude Code writes it')]
        public readonly array $claudeAiOauth = [],
    ) {}

    /**
     * The token that signs in; none when the file holds none.
     *
     * @return Option<string>
     */
    public function accessToken(): Option
    {
        return Option::fromArraysValue($this->claudeAiOauth, 'accessToken')->filter(is_string(...));
    }

    /**
     * Whether Claude renews the login itself, as with a token of a few hours.
     */
    public function isRenewable(): bool
    {
        return ! empty($this->claudeAiOauth['refreshToken']);
    }
}
