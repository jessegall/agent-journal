<?php

declare(strict_types=1);

namespace Domain\Integrations\Exceptions;

use App\Bus\Contracts\CommandRefusal;
use RuntimeException;
use Throwable;

/**
 * GitHub did not accept the token, or did not answer, so no account is connected with it.
 */
final class GithubTokenRefused extends RuntimeException implements CommandRefusal
{
    public static function badCredentials(): self
    {
        return new self('GitHub did not accept this token. Check that it is whole and has not expired.');
    }

    public static function unanswered(Throwable|null $cause = null): self
    {
        return new self('GitHub did not answer, so the token could not be checked. Try again in a moment.', 0, $cause);
    }
}
