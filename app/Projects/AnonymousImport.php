<?php

declare(strict_types=1);

namespace App\Projects;

use App\Models\Projects\ProjectImport;
use App\Models\Projects\ProjectImportBinding;
use App\Projects\Contracts\ImportAccess;

/**
 * An import of a public repository with no account: nothing is recorded beside it, and no credential is ever lent.
 */
final readonly class AnonymousImport implements ImportAccess
{
    public function attachTo(ProjectImport $import): void {}

    public function matches(ProjectImport $import): bool
    {
        return ProjectImportBinding::findOfImport($import->id) === [];
    }
}
