<?php

declare(strict_types=1);

namespace Domain\Projects\Http;

use App\Http\Data\DeletionData;
use App\Http\Data\PageDialogData;
use Override;

/**
 * A dialog that lists what would be lost with a record of the project before its Delete runs.
 */
abstract readonly class ProjectDeletionDialog extends ProjectPageDialog
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function of(string $recordId): PageDialogData
    {
        $name = static::nameOf($recordId);

        return DeletionData::pageDialog($name, $recordId);
    }
}
