<?php

declare(strict_types=1);

namespace App\Drivers\Codex\Dtos;

use App\Engine\Data\JournalDto;

/**
 * Codex's login file as it is read: its tokens, among them the identity token that names whoever signed in.
 */
final class CodexLogin extends JournalDto
{
    /**
     * @param  array<string, mixed>  $tokens
     */
    public function __construct(public readonly array $tokens = []) {}

    /**
     * The identity token; empty when the file holds none.
     */
    public function identityToken(): string
    {
        $token = $this->tokens['id_token'] ?? null;

        if (is_string($token)) {
            return $token;
        }

        return '';
    }
}
