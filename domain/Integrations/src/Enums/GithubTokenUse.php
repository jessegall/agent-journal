<?php

declare(strict_types=1);

namespace Domain\Integrations\Enums;

use Domain\Integrations\Exceptions\GithubTokenRefused;
use Throwable;

/**
 * Whether a GitHub token is one the owner just gave or one the journal keeps: a given token that GitHub refuses is
 * refused beside the field it was typed in, a kept one beside the whole command.
 *
 * @deprecated
 */
enum GithubTokenUse
{
    case Given;
    case Kept;

    public function refused(): GithubTokenRefused
    {
        return GithubTokenRefused::badCredentials($this->field());
    }

    public function unchecked(Throwable|null $cause = null): GithubTokenRefused
    {
        return GithubTokenRefused::unanswered($this->field(), $cause);
    }

    private function field(): string
    {
        return match ($this) {
            self::Given => 'token',
            self::Kept => 'command',
        };
    }
}
