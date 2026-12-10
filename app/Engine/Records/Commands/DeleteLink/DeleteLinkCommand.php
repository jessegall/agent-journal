<?php

declare(strict_types=1);

namespace App\Engine\Records\Commands\DeleteLink;

use App\Engine\Bus\Attributes\AuthenticatedActor;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Records\Commands\LinkCommand;
use App\Engine\Records\Models\Link;

/**
 * Unlinks two records.
 */
final readonly class DeleteLinkCommand extends LinkCommand
{
    public function __construct(
        #[AuthenticatedActor]
        public string $actorId,
        #[Target(Link::class)]
        public string $linkId,
    ) {}
}
