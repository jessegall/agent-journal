<?php

declare(strict_types=1);

namespace Domain\Scripts\Contracts;

/**
 * Brings the text of a script to a user.
 */
interface UserNoticeSender
{
    /**
     * Sends the user the text under the name of the script.
     */
    public function send(string $userId, string $scriptName, string $text): void;
}
