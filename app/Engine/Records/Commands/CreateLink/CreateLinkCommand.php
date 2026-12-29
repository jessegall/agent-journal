<?php

declare(strict_types=1);

namespace App\Engine\Records\Commands\CreateLink;

use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Records\Commands\LinkCommand;
use App\Engine\Records\Resources\LinkResource;

/**
 * Links two records, each written type:id.
 *
 * @extends LinkCommand<LinkResource>
 */
final readonly class CreateLinkCommand extends LinkCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        public string $source,
        public string $target,
        public bool $keepsExisting = false,
    ) {}
}
