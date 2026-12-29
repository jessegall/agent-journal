<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\NoteImportCommit;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Integrations\Data\ImportCommitData;
use Domain\Integrations\Models\RepositoryImport;

#[Handles(NoteImportCommitCommand::class)]
final readonly class NoteImportCommitHandler extends CommandHandler
{
    /**
     * The import with the commit it clones.
     */
    public function handle(NoteImportCommitCommand $command, RepositoryImport $import): RepositoryImport
    {
        $data = ImportCommitData::from(['commit' => $command->commit]);

        $import->cloneFrom($data);

        return $import;
    }
}
