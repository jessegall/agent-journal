<?php

declare(strict_types=1);

namespace App\Agents\Exceptions;

use App\Bus\Contracts\CommandRefusal;
use RuntimeException;
use Throwable;

/**
 * A read of a delegated job or branch was refused: it lies outside the tree the viewer reads, or its cursor was made
 * for another viewer, tree or branch.
 */
final class SubagentReadRefused extends RuntimeException implements CommandRefusal
{
    public static function outsideTree(string $jobId): self
    {
        return new self("Job {$jobId} is not in the tree you read.");
    }

    public static function foreignCursor(Throwable|null $previous = null): self
    {
        return new self(
            'That cursor belongs to another read: start the branch again from its first page.',
            previous: $previous,
        );
    }
}
