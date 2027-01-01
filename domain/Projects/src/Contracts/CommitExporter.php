<?php

declare(strict_types=1);

namespace Domain\Projects\Contracts;

use Domain\Projects\Dto\CommitExport;
use Domain\Projects\Support\StoreCommitExporter;
use Illuminate\Container\Attributes\Bind;

/**
 * Writes the files of one commit of a project into a folder, without history. It waits for a container.
 */
#[Bind(StoreCommitExporter::class)]
interface CommitExporter
{
    /**
     * Writes the files into the folder, which must not exist yet; only an exported outcome leaves it there.
     */
    public function export(string $projectId, string $commit, string $folder): CommitExport;
}
