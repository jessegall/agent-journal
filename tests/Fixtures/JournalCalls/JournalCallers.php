<?php

declare(strict_types=1);

namespace Tests\Fixtures\JournalCalls;

/**
 * Calls the journal call scan reads: on $this->journal, along a chain from it, on a $journal handed in, and a method of
 * the same name on another object, which it leaves out.
 */
final class JournalCallers
{
    public function __construct(private object $journal, private object $response) {}

    public function onTheJournal(): void
    {
        $this->journal->put('route');
    }

    public function alongAChain(): void
    {
        $this->journal->owner()->idleAgent('Agent 2');
    }

    public function onAJournalHandedIn(object $journal): void
    {
        $journal->run('command');
    }

    public function onAnotherObject(): void
    {
        $this->response->patch('route');
    }
}
