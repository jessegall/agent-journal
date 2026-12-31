<?php

declare(strict_types=1);

namespace App\Drivers\Codex\Dto;

use App\Engine\Attributes\RawData;
use App\Engine\Data\JournalDto;
use App\Engine\Options\Option;

/**
 * Codex's login file as it is read: its tokens, among them the identity token that names whoever signed in.
 */
final class CodexLogin extends JournalDto
{
    /**
     * @param  array<string, mixed>  $tokens
     */
    public function __construct(#[RawData('the sign-in as Codex writes it')]
        public readonly array $tokens = []) {}

    /**
     * The identity token; none when the file holds none.
     *
     * @return Option<string>
     */
    public function identityToken(): Option
    {
        return Option::fromArraysValue($this->tokens, 'id_token')->filter(is_string(...));
    }
}
