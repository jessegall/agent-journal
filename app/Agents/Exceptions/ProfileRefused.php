<?php

declare(strict_types=1);

namespace App\Agents\Exceptions;

use App\Bus\Contracts\CommandRefusal;
use App\Drivers\DriverKey;
use RuntimeException;

/**
 * A profile cannot make a start or a turn safe: an unresolved path, account settings or an argument that would undo
 * the profile, or a session whose profile revision was retired.
 *
 * @deprecated
 */
final class ProfileRefused extends RuntimeException implements CommandRefusal
{
    /**
     * A driver start with no model or no effort, which would run at the driver's own default.
     */
    public static function withoutModelOrEffort(DriverKey $driver): self
    {
        return new self("A {$driver} start names no model or no effort, so it would run at the driver's own default.");
    }

    public static function unresolvedSetting(string $what): self
    {
        return new self("the start has an unresolved setting: {$what}");
    }

    public static function settingReplaced(string $path): self
    {
        return new self("the account's protection setting {$path} would replace the start's own");
    }

    public static function retiredRevision(): self
    {
        return new self('The agent runs a profile revision that was retired, so it takes no new turn. End its session and start a new one.');
    }

    public static function requestsUser(): self
    {
        return new self("the account start's settings would make the driver ask a user: it is not started");
    }
}
