<?php

declare(strict_types=1);

namespace App\Engine\Records\Commands\CreateLink;

use App\Engine\Bus\Attributes\AuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Records\Commands\LinkCommand;

/**
 * Links two records, each written type:id.
 */
final readonly class CreateLinkCommand extends LinkCommand implements AuthenticatedCommand
{
    public function __construct(
        #[AuthenticatedActor]
        public string $authenticatedActorId,
        public string $source,
        public string $target,
    ) {}
}
