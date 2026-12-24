<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\DeleteUnusedVolumes;

use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Enums\PageAccess;
use Domain\Projects\Commands\ProjectCommand;

/**
 * Deletes every unused volume the last inspection found, but the files of deleted agents, which have a Delete of
 * their own that shows what is in them first.
 *
 * @extends ProjectCommand<null>
 */
#[PageCommand(PageAccess::Owners)]
final readonly class DeleteUnusedVolumesCommand extends ProjectCommand {}
