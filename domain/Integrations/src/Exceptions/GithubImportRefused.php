<?php

declare(strict_types=1);

namespace Domain\Integrations\Exceptions;

use App\Deprecated\Bus\Contracts\CommandRefusal;
use RuntimeException;

/**
 * A clone of a picked repository that cannot go on: it is not waiting or cloning any more.
 *
 * @deprecated
 */
final class GithubImportRefused extends RuntimeException implements CommandRefusal
{
    public static function ended(string $importId): self
    {
        return new self("The clone {$importId} has ended: pick the repository again.");
    }
}
