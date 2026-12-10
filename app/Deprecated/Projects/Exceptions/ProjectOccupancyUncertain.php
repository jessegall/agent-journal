<?php

declare(strict_types=1);

namespace App\Deprecated\Projects\Exceptions;

use App\Deprecated\Bus\Contracts\CommandRefusal;
use App\Deprecated\Sharing\Concerns\RendersRefusal;
use App\Deprecated\Sharing\Contracts\Refusals\CodedRefusal;
use App\Deprecated\States\Engine\Enums\RefusalCode;
use RuntimeException;

/**
 * A project change refused because a session that holds the project did not answer, so nobody can say it is free.
 *
 * @deprecated
 */
final class ProjectOccupancyUncertain extends RuntimeException implements CodedRefusal, CommandRefusal
{
    use RendersRefusal;

    public static function forProject(string $projectId): self
    {
        return new self("Not every session working in project {$projectId} answered, so it may still be in use. Try again.");
    }

    public function refusalCode(): RefusalCode
    {
        return RefusalCode::Unavailable;
    }

    protected function status(): int
    {
        return 409;
    }
}
