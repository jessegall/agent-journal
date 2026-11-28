<?php

declare(strict_types=1);

namespace App\Problems;

use Illuminate\Database\ConnectionInterface;

/**
 * The installation's one lock on numbering console changes, held until the transaction ends: a change that commits
 * later never takes a lower number than one a reader already saw.
 */
final readonly class ProblemChangeLock
{
    private const string KEY = 'journal.problem-changes';

    public function __construct(private ConnectionInterface $database) {}

    public function acquire(): void
    {
        $this->database->statement('select pg_advisory_xact_lock(hashtext(?))', [self::KEY]);
    }
}
