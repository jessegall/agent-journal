<?php

declare(strict_types=1);

namespace Domain\Projects\Mcp\Tools\Concerns;

use App\Engine\Actors\CurrentActor;
use Domain\Projects\Data\FolderWorkData;
use Domain\Projects\Data\FolderWorkReportData;
use Domain\Projects\Support\MachineFolder;
use Illuminate\Container\Container;
use Override;

/**
 * Answers a tool that started or stopped a command in a machine's folder with what became of it after a while.
 */
trait FollowsFolderWork
{
    use RegistersForFolderAgents;

    /**
     * {@inheritDoc}
     *
     * @param  FolderWorkData  $result
     * @return FolderWorkReportData
     */
    #[Override]
    protected function outputOf(mixed $result): FolderWorkReportData
    {
        $container = Container::getInstance();
        $actor = $container->make(CurrentActor::class)->actor();
        $folder = $container->make(MachineFolder::class);

        return $folder->reportOf($folder->follow($actor, $result->id));
    }
}
