<?php

declare(strict_types=1);

namespace App\Connections\Exceptions;

use RuntimeException;

/**
 * An invitation code with a character outside base64url; the invitation code itself is never repeated in the message.
 */
final class InvitationCodeMalformed extends RuntimeException
{
    public static function outsideBase64Url(): self
    {
        return new self('The invitation code holds a character outside base64url.');
    }
}
