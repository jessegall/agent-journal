<?php

declare(strict_types=1);

namespace App\Connections\Exceptions;

use App\Bus\Contracts\CommandRefusal;
use App\Contracts\Refusals\CodedRefusal;
use App\Engine\Enums\RefusalCode;
use App\Exceptions\Concerns\ThrowsLater;
use RuntimeException;

/**
 * A connection through the GitHub CLI that cannot be made: no host runs on the owner's machine, or the machine's gh
 * gave no token; the owner is told why and nothing is connected.
 */
final class GithubCliRefused extends RuntimeException implements CodedRefusal, CommandRefusal
{
    /**
     * @use ThrowsLater<GithubCliRefused>
     */
    use ThrowsLater;

    public static function noMachineHost(): self
    {
        return new self('No host runs on this machine itself, so its GitHub CLI cannot be asked. '
            .'Run scripts/machine-host.sh on it first.');
    }

    public static function notAnswered(): self
    {
        return new self('The machine did not answer in time. Try again.');
    }

    public static function notInstalled(): self
    {
        return new self('The GitHub CLI (gh) is not installed on this machine.');
    }

    public static function notSignedIn(): self
    {
        return new self('The GitHub CLI on this machine is not signed in: run gh auth login there first.');
    }

    public static function unreadable(): self
    {
        return new self('The GitHub CLI on this machine gave no token the journal can use.');
    }

    public static function reconnectThroughCli(): self
    {
        return new self('This account came from the GitHub CLI on this machine: '
            .'connect it again through the GitHub CLI.');
    }

    public function refusalCode(): RefusalCode
    {
        return RefusalCode::Unavailable;
    }
}
