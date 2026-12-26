<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Options\Option;
use Domain\Core\Agents\Contracts\JournalTeacher;

/**
 * Finds what teaches an agent to work with the journal.
 */
final readonly class JournalTeacherReader
{
    public function __construct(private Journal $journal) {}

    /**
     * The first teacher among the domains that are on; none when no domain teaches it.
     *
     * @return Option<JournalTeacher>
     */
    public function first(): Option
    {
        return Option::fromArraysValue($this->journal->extensions()->implementing(JournalTeacher::class)->make(), 0);
    }
}
