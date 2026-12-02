<?php

declare(strict_types=1);

namespace App\Access\Data;

use App\Access\Contracts\AuthoritySource;
use App\Attributes\Commands\Authorize;
use App\Bus\Contracts\Command;
use App\Profiles\Data\ProfileSnapshot;
use Spatie\LaravelData\Dto;

/**
 * An agent's authority: the admitted profile revision its session was started with.
 */
final class StartProfileAuthority extends Dto implements AuthoritySource
{
    public function __construct(public readonly ProfileSnapshot $profile) {}

    /**
     * Whether the pinned profile admits this application command.
     *
     * @param  class-string<Command<mixed>>  $command
     */
    public function admits(string $command, Authorize $authorize): bool
    {
        return $this->profile->admits($command, $authorize)->isAllowed;
    }

    public function description(): string
    {
        return "revision {$this->profile->revision} of profile {$this->profile->key->key}";
    }

    public function canRunApplicationCommands(): bool
    {
        return true;
    }

    public function profileKey(): string
    {
        return (string) $this->profile->key;
    }
}
