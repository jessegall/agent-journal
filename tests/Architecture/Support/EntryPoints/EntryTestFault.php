<?php

declare(strict_types=1);

namespace Tests\Architecture\Support\EntryPoints;

/**
 * One fault of the entry point gate: its type, what it is about (an entry's name, or a test file for a test of no
 * kind or a machinery test) and the line the gate shows for it.
 */
final readonly class EntryTestFault
{
    public function __construct(public EntryFault $fault, public string $subject, public string $message) {}

    /**
     * The fault and its subject, which a fixture compares without the wording.
     *
     * @return array{EntryFault, string}
     */
    public function key(): array
    {
        return [$this->fault, $this->subject];
    }
}
