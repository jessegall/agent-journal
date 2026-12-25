<?php

declare(strict_types=1);

namespace Domain\Tags\Commands\TagRecords;

use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Bus\Enums\PageAccess;
use Domain\Tags\Commands\TagCommand;
use Domain\Tags\Data\TagRecordsData;
use Domain\Tags\Resources\TagResource;

/**
 * Puts a tag on records, and makes the tag when there is none of that name.
 *
 * @extends TagCommand<TagResource>
 */
#[PageCommand(PageAccess::Everyone)]
final readonly class TagRecordsCommand extends TagCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(public TagRecordsData $data) {}
}
