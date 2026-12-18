<?php

declare(strict_types=1);

namespace App\Engine\Publishing\Commands\ComparePublication;

use App\Engine\Bus\Command;
use App\Engine\Publishing\Resources\AgentPublicationResource;

/**
 * Keeps the digest of the files an agent would get now, to compare with the version it has in use.
 *
 * @extends Command<AgentPublicationResource>
 */
final readonly class ComparePublicationCommand extends Command
{
    public function __construct(public string $actorId, public string $currentDigest) {}
}
