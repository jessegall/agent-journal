<?php

declare(strict_types=1);

namespace App\Engine\Publishing\Commands\ComparePublication;

use App\Engine\Bus\Command;

/**
 * Keeps the digest of the files an agent would get now, to compare with the version it has in use.
 */
final readonly class ComparePublicationCommand extends Command
{
    public function __construct(public string $actorId, public string $currentDigest) {}
}
