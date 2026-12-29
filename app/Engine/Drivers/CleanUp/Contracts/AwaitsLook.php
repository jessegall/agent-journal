<?php

declare(strict_types=1);

namespace App\Engine\Drivers\CleanUp\Contracts;

/**
 * A copy the journal cannot read itself, which whoever holds it looks at when asked to remove it.
 */
interface AwaitsLook extends AgentCopy
{
    /**
     * Has the copy looked at anew, and removed once nothing but the loose files that may be lost is in it.
     *
     * @param  string  $askerActorId  who hears of what keeps it
     * @param  list<string>  $lostFiles
     * @return void
     */
    public function askToRemove(string $askerActorId, array $lostFiles): void;

    /**
     * What a user or an agent reads while it waits for the look.
     */
    public function waitText(): string;

    /**
     * The same in a word or two, for a screen.
     */
    public function waitNotice(): string;

    /**
     * Whether somebody asked for its removal and it still waits.
     */
    public function isAskedFor(): bool;
}
