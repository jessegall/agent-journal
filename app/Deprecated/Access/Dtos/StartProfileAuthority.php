<?php

declare(strict_types=1);

namespace App\Deprecated\Access\Dtos;

use App\Deprecated\Access\Contracts\AuthoritySource;
use App\Deprecated\Sessions\Data\ProfileSnapshot;
use Spatie\LaravelData\Dto;

/**
 * An agent's authority: the admitted profile revision its session was started with.
 *
 * @deprecated
 */
final class StartProfileAuthority extends Dto implements AuthoritySource
{
    /**
     * @param  ProfileSnapshot|null  $profile  the profile revision the start was pinned to; none for an agent without one
     */
    public function __construct(public readonly ProfileSnapshot|null $profile = null) {}

    public function description(): string
    {
        if ($this->profile === null) {
            return 'an agent without a profile';
        }

        return "revision {$this->profile->revision} of profile {$this->profile->key->key}";
    }

    public function canRunApplicationCommands(): bool
    {
        return true;
    }

    public function canUseEveryProject(): bool
    {
        return false;
    }

    public function canUseAgentProject(): bool
    {
        return true;
    }

    public function isOwner(): bool
    {
        return false;
    }
}
