<?php

declare(strict_types=1);

namespace App\Bus\Middleware;

use App\Actors\Contracts\CurrentActor;
use App\Bus\CommandCall;
use App\Bus\CommandEntrance;
use App\Bus\CommandNesting;
use App\Bus\Contracts\CommandMiddleware;
use App\Bus\Enums\CommandEntry;
use App\Bus\Exceptions\CommandNotRegistered;
use App\Support\CommandRegistry;
use Closure;

/**
 * Before the transaction, a command runs only through its own entry: a trusted entry's command only when that entry
 * dispatched it, and an application command never from a trusted entry at the top level. A command a handler dispatches
 * follows the one that dispatched it.
 */
final readonly class CheckEntry implements CommandMiddleware
{
    public function __construct(
        private CommandRegistry $registry,
        private CommandEntrance $entrance,
        private CommandNesting $nesting,
        private CurrentActor $actors,
    ) {}

    public function handle(CommandCall $call, Closure $next): mixed
    {
        $entry = $this->registry->entryOf($call->name());

        if ($this->isApplicationInCleanup($entry)) {
            throw CommandNotRegistered::for($call->name());
        }

        $hasRefusedEntry = ! $this->entrance->admits($entry);
        $isNestedApplicationCall = $entry === CommandEntry::Application && $this->nesting->isNested();

        if ($this->refusesEntry($isNestedApplicationCall, $hasRefusedEntry, $entry)) {
            throw CommandNotRegistered::for($call->name());
        }

        return $next($call);
    }

    /**
     * An actor's own authority decides, unless trusted work opened the application's entrance for its commands.
     */
    private function canRunApplicationCommands(): bool
    {
        if ($this->hasApplicationEntryOrNoActor()) {
            return true;
        }

        return $this->actors->authority()->canRunApplicationCommands();
    }

    private function isApplicationInCleanup(\App\Bus\Enums\CommandEntry $entry): bool
    {
        return $entry === CommandEntry::Application && $this->entrance->current() === CommandEntry::EngineCleanup;
    }

    private function refusesEntry(
        bool $isNestedApplicationCall,
        bool $hasRefusedEntry,
        \App\Bus\Enums\CommandEntry $entry,
    ): bool
    {
        return ! $isNestedApplicationCall
            && ($hasRefusedEntry || ($entry === CommandEntry::Application && ! $this->canRunApplicationCommands()));
    }

    private function hasApplicationEntryOrNoActor(): bool
    {
        return $this->entrance->isOpenedForApplication() || ! $this->actors->hasActor();
    }
}
