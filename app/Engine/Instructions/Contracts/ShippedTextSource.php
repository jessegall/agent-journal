<?php

declare(strict_types=1);

namespace App\Engine\Instructions\Contracts;

/**
 * Gives the texts a user wrote over pieces of instructions the journal or a domain ships.
 */
interface ShippedTextSource
{
    /**
     * The user's text of each changed piece, by the key of the piece.
     *
     * @return array<string, string>
     */
    public function changedTexts(): array;
}
