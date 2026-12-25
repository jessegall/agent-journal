<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Support;

use App\Engine\Files\Contracts\TemporaryFolderSource;
use App\Engine\Files\Dto\TemporaryFolder;
use Domain\Core\Inboxes\Models\Upload;
use Override;

/**
 * The folders of the sent files that were written before their chat was locked.
 */
final readonly class StagedFileFolderSource implements TemporaryFolderSource
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function temporaryFolders(): array
    {
        return [TemporaryFolder::in(Upload::disk()->path(StagedFile::FOLDER))];
    }
}
