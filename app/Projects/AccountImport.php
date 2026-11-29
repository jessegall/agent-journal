<?php

declare(strict_types=1);

namespace App\Projects;

use App\Models\Projects\ProjectImport;
use App\Models\Projects\ProjectImportBinding;
use App\Projects\Contracts\ImportAccess;
use App\Projects\Values\RepositoryBinding;

/**
 * An import through one of the owner's accounts, bound to its issuer, provider account and approved instance.
 */
final readonly class AccountImport implements ImportAccess
{
    public function __construct(public RepositoryBinding $binding) {}

    public function attachTo(ProjectImport $import): void
    {
        ProjectImportBinding::create($import, $this->binding);
    }

    public function matches(ProjectImport $import): bool
    {
        $rows = ProjectImportBinding::findOfImport($import->id);

        return $rows !== [] && $rows[0]->repository_binding->isSameAs($this->binding);
    }
}
