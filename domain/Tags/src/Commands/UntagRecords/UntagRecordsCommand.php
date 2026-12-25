<?php

declare(strict_types=1);

namespace Domain\Tags\Commands\UntagRecords;

use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Bus\Enums\PageAccess;
use Domain\Tags\Commands\TagCommand;
use Domain\Tags\Data\UntagRecordsData;

/**
 * Takes tags off records.
 *
 * @extends TagCommand<null>
 */
#[PageCommand(PageAccess::Everyone)]
final readonly class UntagRecordsCommand extends TagCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(public UntagRecordsData $data) {}
}
